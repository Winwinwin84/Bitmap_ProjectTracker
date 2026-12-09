<?php

/*
|--------------------------------------------------------------------------
| Launch SSO (consumer side)
|--------------------------------------------------------------------------
|
| Tokens are minted by Staff Hub and verified here with the shared secret.
| A token is accepted only if the signature matches, it has not expired,
| and its jti has not been seen before.
|
*/

return [

    'secret' => env('SSO_SHARED_SECRET', ''),

    // Staff Hub base URL; used for the shared-secret credential-check API
    // fallback so Staff Hub accounts can sign in here directly.
    'hub_url' => env('SSO_HUB_URL', ''),

    // Clock skew tolerance, in seconds.
    'leeway' => 5,

    // How long consumed jtis are remembered to prevent replay.
    'jti_ttl' => 120,

];
