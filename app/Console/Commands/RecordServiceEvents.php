<?php

namespace App\Console\Commands;

use App\Models\Check;
use App\Models\Service;
use App\Models\ServiceDay;
use App\Services\ServiceCatalog;
use App\Support\ServiceEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class RecordServiceEvents extends Command
{
    protected $signature = 'status:events';

    protected $description = 'Record background service events';

    public function handle(): int
    {
        $token = config('status.events.token');

        if (! is_string($token) || $token === '') {
            $this->error('Set STATUS_EVENTS_TOKEN before recording service events.');

            return self::FAILURE;
        }

        ServiceCatalog::sync();

        try {
            $response = Http::timeout(config('status.timeout'))
                ->withHeaders([
                    'Authorization' => $token,
                    'Accept' => 'application/json',
                ])
                ->get(config('status.events.url'), [
                    'min' => config('status.events.window_minutes'),
                ]);
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Service events request failed.');

            return self::FAILURE;
        }

        if (! $response->successful()) {
            $this->error('Service events request failed: '.$response->status());

            return self::FAILURE;
        }

        $rows = $response->json();

        if (! is_array($rows) || ! array_is_list($rows)) {
            $this->error('Service events response was not a list.');

            return self::FAILURE;
        }

        $services = Service::query()
            ->where('kind', 'event')
            ->where('enabled', true)
            ->get()
            ->keyBy(fn (Service $service) => $service->server.'|'.$service->event);

        $stored = 0;

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['server'], $row['event'], $row['time_stamp'], $row['value'])) {
                continue;
            }

            $service = $services->get($row['server'].'|'.$row['event']);

            if ($service === null) {
                continue;
            }

            $checkedAt = Carbon::parse($row['time_stamp'], 'UTC')->timezone(config('app.timezone'));
            $value = (float) $row['value'];
            $ok = ServiceEvent::isOk($service->event, $value);

            $created = DB::transaction(function () use ($service, $checkedAt, $value, $ok): bool {
                $exists = Check::query()
                    ->where('service_id', $service->id)
                    ->where('checked_at', $checkedAt)
                    ->exists();

                if ($exists) {
                    return false;
                }

                Check::query()->create([
                    'service_id' => $service->id,
                    'checked_at' => $checkedAt,
                    'ok' => $ok,
                    'value' => $value,
                ]);

                $day = ServiceDay::query()->firstOrCreate(
                    [
                        'service_id' => $service->id,
                        'day' => $checkedAt->toDateString(),
                    ],
                    [
                        'checks' => 0,
                        'oks' => 0,
                    ],
                );

                $day->increment('checks');

                if ($ok) {
                    $day->increment('oks');
                }

                return true;
            });

            if ($created) {
                $stored++;
            }
        }

        $this->info("Stored {$stored} service events.");

        return self::SUCCESS;
    }
}
