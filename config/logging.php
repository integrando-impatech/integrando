<?php

return [

    'channels' => [

        // One line for each run of the scheduled task of the server.
        'schedule' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule.log'),
            'days' => 2,
        ],

    ],

];
