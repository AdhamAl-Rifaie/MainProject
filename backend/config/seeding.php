<?php

return [
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Admin'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],
    'pharmacy_staff' => [
        'name' => env('SEED_PHARMACY_STAFF_NAME', 'Pharmacy Staff'),
        'email' => env('SEED_PHARMACY_STAFF_EMAIL'),
        'password' => env('SEED_PHARMACY_STAFF_PASSWORD'),
    ],
];
