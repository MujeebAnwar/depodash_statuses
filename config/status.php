<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Probe limits
    |--------------------------------------------------------------------------
    |
    | A homepage check that returns HTTP 2xx is up. Responses slower than
    | slow_ms are shown as degraded even though they still count as up.
    |
    */

    'timeout' => (int) env('STATUS_TIMEOUT', 10),

    'slow_ms' => (int) env('STATUS_SLOW_MS', 3000),

    'history_days' => 90,

    'past_days' => 14,

    /*
    |--------------------------------------------------------------------------
    | Background service events
    |--------------------------------------------------------------------------
    |
    | Polled every 10 minutes. The feed keeps 30 days, and the default
    | request returns the last 40 minutes from the production servers.
    | Capacity and job counts stay off the public board.
    |
    */

    'events' => [
        'url' => env('STATUS_EVENTS_URL', 'https://myprocat.com/api/service_events.php'),
        'token' => env('STATUS_EVENTS_TOKEN'),
        'window_minutes' => (int) env('STATUS_EVENTS_WINDOW', 40),
        'stale_minutes' => 25,
    ],

    'groups' => [
        [
            'name' => 'Web services',
            'sort_order' => 1,
            'services' => [
                ['name' => 'CasePad', 'kind' => 'http', 'url' => 'https://casepad.cloud', 'sort_order' => 1],
                ['name' => 'OmniRecord', 'kind' => 'http', 'url' => 'https://live.depodash.com', 'sort_order' => 2],
                ['name' => 'Omniscope', 'kind' => 'http', 'url' => 'https://omniscope.omnirecord.com/', 'sort_order' => 3],
                ['name' => 'Myprocat.com', 'kind' => 'http', 'url' => 'https://myprocat.com', 'sort_order' => 4],
            ],
        ],
        [
            'name' => 'CasePad',
            'sort_order' => 2,
            'services' => [
                ['name' => 'Server', 'kind' => 'event', 'server' => 'casepad.cloud', 'event' => 'server_exists', 'sort_order' => 1],
                ['name' => 'Remote editing', 'kind' => 'event', 'server' => 'casepad.cloud', 'event' => 're_service', 'sort_order' => 2],
            ],
        ],
        [
            'name' => 'OmniRecord',
            'sort_order' => 3,
            'services' => [
                ['name' => 'Server', 'kind' => 'event', 'server' => 'live.depodash.com', 'event' => 'server_exists', 'sort_order' => 1],
                ['name' => 'Speech recognition', 'kind' => 'event', 'server' => 'live.depodash.com', 'event' => 'speech_tunnel', 'sort_order' => 2],
                ['name' => 'Live conference', 'kind' => 'event', 'server' => 'live.depodash.com', 'event' => 'conf_service', 'sort_order' => 3],
                ['name' => 'Export', 'kind' => 'event', 'server' => 'live.depodash.com', 'event' => 'export_service', 'sort_order' => 4],
            ],
        ],
        [
            'name' => 'MyProcat',
            'sort_order' => 4,
            'services' => [
                ['name' => 'Server', 'kind' => 'event', 'server' => 'myprocat.com', 'event' => 'server_exists', 'sort_order' => 1],
                ['name' => 'Speech recognition', 'kind' => 'event', 'server' => 'myprocat.com', 'event' => 'speech_tunnel', 'sort_order' => 2],
                ['name' => 'Export', 'kind' => 'event', 'server' => 'myprocat.com', 'event' => 'export_service', 'sort_order' => 3],
            ],
        ],
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Status Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
