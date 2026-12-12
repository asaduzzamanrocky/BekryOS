<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login Tenant
    |--------------------------------------------------------------------------
    |
    | The bakery whose name and branches are shown on the login page. When this
    | is empty the first bakery is used. It only affects what is displayed; each
    | sign-in is still checked against the user's own role and branch access.
    |
    */

    'login_tenant_id' => env('BAKERY_LOGIN_TENANT_ID'),

];
