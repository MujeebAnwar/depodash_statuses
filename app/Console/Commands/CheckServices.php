<?php

namespace App\Console\Commands;

use App\Models\Check;
use App\Models\Service;
use App\Models\ServiceDay;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CheckServices extends Command
{
    protected $signature = 'status:check';

    protected $description = 'Ping each enabled service and record uptime';

    public function handle(): int
    {
        $services = Service::query()
            ->where('enabled', true)
            ->where('kind', 'http')
            ->whereNotNull('url')
            ->orderBy('sort_order')
            ->get();

        if ($services->isEmpty()) {
            $this->info('No services to check.');

            return self::SUCCESS;
        }

        $results = [];

        foreach ($services as $service) {
            $results[] = $this->probe($service);
        }

        $connectionFailures = array_filter($results, fn (array $result) => $result['connection_error']);

        if (count($connectionFailures) === count($results)) {
            $this->warn('Every website failed to connect, so this run was not recorded.');

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            $this->store($result);
        }

        $deleted = Check::query()
            ->where('checked_at', '<', now()->subDays(config('status.history_days')))
            ->delete();

        if ($deleted > 0) {
            $this->info("Purged {$deleted} checks older than ".config('status.history_days').' days.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{service: Service, checked_at: Carbon, ok: bool, http_status: ?int, latency: ?int, connection_error: bool}
     */
    private function probe(Service $service): array
    {
        $checkedAt = now();
        $httpStatus = null;
        $latency = null;
        $ok = false;
        $connectionError = false;
        $timeout = max(1, (int) config('status.timeout'));

        try {
            $started = microtime(true);
            $response = Http::timeout($timeout)
                ->connectTimeout(min(5, $timeout))
                ->retry(2, 200, function (\Throwable $exception, mixed $request = null, ?string $method = null): bool {
                    return $exception instanceof ConnectionException || $exception instanceof TransferException;
                }, throw: false)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; OmniRecordStatus/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($service->url);
            $latency = (int) round((microtime(true) - $started) * 1000);
            $httpStatus = $response->status();
            $ok = $httpStatus >= 200 && $httpStatus < 300;
        } catch (ConnectionException|TransferException $exception) {
            report($exception);
            $connectionError = true;
        } catch (\Throwable $exception) {
            report($exception);
        }

        return [
            'service' => $service,
            'checked_at' => $checkedAt,
            'ok' => $ok,
            'http_status' => $httpStatus,
            'latency' => $latency,
            'connection_error' => $connectionError,
        ];
    }

    /**
     * @param  array{service: Service, checked_at: Carbon, ok: bool, http_status: ?int, latency: ?int, connection_error: bool}  $result
     */
    private function store(array $result): void
    {
        $service = $result['service'];
        $checkedAt = $result['checked_at'];
        $ok = $result['ok'];

        DB::transaction(function () use ($service, $checkedAt, $ok, $result): void {
            Check::query()->create([
                'service_id' => $service->id,
                'checked_at' => $checkedAt,
                'ok' => $ok,
                'http_status' => $result['http_status'],
                'latency_ms' => $result['latency'],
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
        });

        $label = $ok ? 'ok' : 'FAIL';
        $status = $result['http_status'] ?? '---';
        $timing = $result['latency'] === null ? 'timeout' : $result['latency'].'ms';
        $this->line("{$service->name}  {$label}  {$status}  {$timing}");
    }
}
