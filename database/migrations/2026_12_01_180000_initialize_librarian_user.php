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
        // Preserve the account: it may predate this migration or have been updated since.
    }
};
