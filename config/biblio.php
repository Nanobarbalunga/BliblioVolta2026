<?php

use App\Actions\LibrarianAccount;

return [
    'librarian' => [
        'name' => env('APP_USER', 'root'),
        'email' => env('APP_EMAIL', LibrarianAccount::DEFAULT_EMAIL),
        'password' => env('APP_PASSWORD', 'password'),
    ],
];
