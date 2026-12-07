<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->date('borrowed_on');//preso in prestito
            $table->date('returned_on')->nullable();//restituito (se null il prestito é 'aperto')
            $table->timestamps();

            $table->index(['book_id', 'returned_on']);
            $table->index(['returned_on', 'borrowed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
