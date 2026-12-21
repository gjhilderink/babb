<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Programma (tijdschema) van een evenement, eventueel verspreid over meerdere dagen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_programma_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->date('datum');
            $table->time('start_tijd')->nullable();
            $table->time('eind_tijd')->nullable();
            $table->string('onderdeel');
            $table->string('locatie')->nullable();
            $table->text('toelichting')->nullable();
            $table->decimal('kosten', 10, 2)->nullable();
            $table->unsignedInteger('volgorde')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_programma_items');
    }
};
