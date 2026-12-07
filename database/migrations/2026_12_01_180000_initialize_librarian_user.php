<?php

use App\Actions\LibrarianAccount;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(LibrarianAccount::class)->initialize();
    }

    public function down(): void
    {
        // Preserva l'account: potrebbe essere stato creato prima di questa migrazione o aggiornato successivamente.
    }
};
