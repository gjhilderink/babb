<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per seizoen vrijgeven van een afdrachtoverzicht (bijv. aan de sponsorcommissie). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afdracht_vrijgaven', function (Blueprint $table) {
            $table->id();
            $table->string('soort', 30);
            $table->unsignedSmallInteger('jaar');
            $table->timestamp('vrijgegeven_op');
            $table->foreignId('vrijgegeven_door')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['soort', 'jaar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afdracht_vrijgaven');
    }
};
