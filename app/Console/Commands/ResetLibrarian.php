<?php

namespace App\Console\Commands;

use App\Actions\LibrarianAccount;
use Illuminate\Console\Command;

class ResetLibrarian extends Command
{
    protected $signature = 'bliblio-user:reset {--hard : Elimina e ricrea il bibliotecario}';

    protected $aliases = ['biblio-user:reset'];

    protected $description = 'Ripristina nome, email e password del bibliotecario';

    public function handle(LibrarianAccount $account): int
    {
        $hard = (bool) $this->option('hard');
        $user = $account->reset($hard);

        if ($user === null) {
            $this->error('Bibliotecario non trovato. Usa biblio-user:init per crearlo.');

            return self::FAILURE;
        }

        $message = $hard ? 'Bibliotecario inizializzato' : 'Bibliotecario aggiornato';
        $this->info("{$message} ({$user->email}).");

        return self::SUCCESS;
    }
}
