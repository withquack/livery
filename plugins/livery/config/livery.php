<?php

// What a deployment tells livery, from its environment. Pelican reads this file as config('livery').
return [
    // Where a browser goes once logged out: the account provider's own log out, when people log in only through it, so
    // that logging out of the panel logs out there too. Without it, the panel's login page.
    'logout_url' => env('LIVERY_LOGOUT_URL'),
];
