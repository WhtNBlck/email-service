<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fixed dashboard admin
    |--------------------------------------------------------------------------
    |
    | Login is denied when either value is empty. Store only a password hash
    | (php artisan tinker → Hash::make('...')). Never commit a real password.
    |
    */

    'admin_email' => env('DASHBOARD_ADMIN_EMAIL'),

    'admin_password_hash' => env('DASHBOARD_ADMIN_PASSWORD_HASH'),

];
