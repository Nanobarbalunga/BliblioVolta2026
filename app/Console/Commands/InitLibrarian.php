<?php

namespace App\Console\Commands;

use App\Actions\LibrarianAccount;
use Illuminate\Console\Command;

class InitLibrarian extends Command
{
    protected $signature = 'biblio-user:init';

    protected $description = 'Crea il bibliotecario configurato se non esiste già';

    public function handle(LibrarianAccount $account): int
    {
        $user = $account->initialize();

        if ($user->wasRecentlyCreated) {
            $this->info("Bibliotecario creato ({$user->email}).");
        } else {
            $this->info("Il bibliotecario {$user->email} esiste già.");
        }

        return self::SUCCESS;
    }
}
