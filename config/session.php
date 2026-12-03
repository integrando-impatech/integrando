<?php

$path = rtrim((string) parse_url((string) env('APP_URL', ''), PHP_URL_PATH), '/');

return [

    // Staging may live in a folder of the same address as the live site. Its own cookie name and
    // path keep a login on one from ending the login on the other.
    'cookie' => 'integrando-'.env('APP_ENV', 'production'),

    'path' => $path.'/',

];
