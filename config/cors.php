<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | Laravel's default lets a browser on any site read api/* responses.  No
    | browser code uses the export API, so CORS is off.  To let another site
    | use it, add the path to paths and the site to allowed_origins.
    |
    | Clients that aren't browsers, such as curl, aren't affected.
    |
    */

    'paths' => [],

    'allowed_methods' => ['*'],

    'allowed_origins' => [],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
