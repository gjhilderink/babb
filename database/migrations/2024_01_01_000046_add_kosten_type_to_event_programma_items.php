<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Programmakosten eenmalig of per deelnemer, en het verwachte aantal
 * deelnemers van een evenement om per-deelnemer-kosten mee uit te rekenen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_programma_items', function (Blueprint $table) {
            $table->string('kosten_type', 20)->default('eenmalig')->after('kosten');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('aantal_deelnemers')->nullable()->after('max_attendees');
        });
    }

    public function down(): void
    {
        Schema::table('event_programma_items', function (Blueprint $table) {
            $table->dropColumn('kosten_type');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('aantal_deelnemers');
        });
    }
};
