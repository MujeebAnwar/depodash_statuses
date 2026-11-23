<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServiceGroup;

class ServiceCatalog
{
    public static function sync(): void
    {
        $kept = [];

        foreach (config('status.groups') as $group) {
            $model = ServiceGroup::query()->updateOrCreate(
                ['name' => $group['name']],
                ['sort_order' => $group['sort_order']],
            );

            foreach ($group['services'] as $service) {
                $lookup = $service['kind'] === 'event'
                    ? ['server' => $service['server'], 'event' => $service['event']]
                    : ['url' => $service['url']];

                $kept[] = Service::query()->updateOrCreate($lookup, [
                    'service_group_id' => $model->id,
                    'name' => $service['name'],
                    'kind' => $service['kind'],
                    'server' => $service['server'] ?? null,
                    'event' => $service['event'] ?? null,
                    'url' => $service['url'] ?? null,
                    'enabled' => true,
                    'sort_order' => $service['sort_order'],
                ])->id;
            }
        }

        if ($kept !== []) {
            Service::query()->whereNotIn('id', $kept)->update(['enabled' => false]);
        }
    }
}
