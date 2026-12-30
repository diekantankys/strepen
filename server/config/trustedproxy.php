<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The IP addresses (comma separated) of the reverse proxies in front of the
    | app, or '*' to trust any proxy. Used by the TrustProxies middleware.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
