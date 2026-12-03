<?php

return [

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),

        // The old site let PHP choose the algorithm. Any hash that PHP can check is accepted.
        'verify' => false,

        'limit' => null,
    ],

];
