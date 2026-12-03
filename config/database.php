<?php

use Pdo\Mysql;

$mysql = [
    'driver' => 'mysql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'integrando'),
    'username' => env('DB_USERNAME', 'integrando'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_0900_ai_ci',
    'prefix_indexes' => true,
    'strict' => true,

    // The same offset as the application, so that the database and PHP agree on the hour.
    'timezone' => '-03:00',

    // Each query sees what other transactions committed before it. With MySQL's default,
    // a booking that waits for a lock would still read the data from before the wait.
    'isolation_level' => 'READ COMMITTED',

    'options' => array_filter([
        Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]),
];

return [

    'default' => 'mysql',

    'connections' => [

        'mysql' => [...$mysql, 'prefix' => env('DB_PREFIX', '')],

        // The tables of the old site, in the same database. The application only reads them.
        'legacy' => [...$mysql, 'prefix' => ''],

    ],

];
