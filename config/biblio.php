<?php

use App\Actions\LibrarianAccount;

return [
    'librarian' => [
        'name' => env('BIBLIO_USER', 'root'),
        'email' => env('BIBLIO_EMAIL', LibrarianAccount::DEFAULT_EMAIL),
        'password' => env('BIBLIO_PASSWORD', 'password'),
    ],
];
