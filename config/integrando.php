<?php

return [

    /*
     * Whom people contact when the site can't help them.
     */
    'contact' => 'extensao@impatech.edu.br',

    /*
     * The proxies whose X-Forwarded-For header gives the address of the visitor, separated by
     * commas. Their other headers are never used, because the server's proxy says "http" for https.
     */
    'trusted_proxies' => env('TRUSTED_PROXIES') ? explode(',', env('TRUSTED_PROXIES')) : [],

    /*
     * The password of the invented accounts on staging. The README shows the one for local use,
     * so staging needs its own.
     */
    'demo_password' => env('DEMO_PASSWORD'),

    /*
     * The project mailbox that receives a hidden copy of every email without an access link.
     */
    'mail_copy_to' => env('MAIL_COPY_TO'),

    /*
     * Staging sends every email to this address and never to the real recipient.
     */
    'staging_mailbox' => env('STAGING_MAILBOX'),

];
