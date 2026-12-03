<?php

return [

    'disks' => [

        // Files for the maintainers, such as the comparison of hours. No address serves them.
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => true,
        ],

    ],

];
