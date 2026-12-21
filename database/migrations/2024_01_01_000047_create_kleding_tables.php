<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Voorraadbeheer kleding: artikelen (bijv. "Jas met logo") met per maat
 * een voorraad. Plus de rechten kleding.view / kleding.manage in de ACL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kleding_artikelen', function (Blueprint $table) {
            $table->id();
            $table->string('naam');
            $table->text('omschrijving')->nullable();
            $table->boolean('actief')->default(true);
            $table->timestamps();
        });

        Schema::create('kleding_voorraad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kleding_artikel_id')->constrained('kleding_artikelen')->cascadeOnDelete();
            $table->string('maat', 10);
            $table->integer('aantal')->default(0);
            $table->timestamps();

            $table->unique(['kleding_artikel_id', 'maat']);
        });

        // Rechten: bestuur mag inzien en beheren, andere rollen niets.
        $row = DB::table('settings')->where('key', 'acl')->first();
        if ($row) {
            $acl = json_decode($row->value, true) ?? [];
            foreach ($acl as $role => $rechten) {
                $acl[$role]['kleding.view']   ??= $role === 'bestuur';
                $acl[$role]['kleding.manage'] ??= $role === 'bestuur';
            }
            DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kleding_voorraad');
        Schema::dropIfExists('kleding_artikelen');

        $row = DB::table('settings')->where('key', 'acl')->first();
        if ($row) {
            $acl = json_decode($row->value, true) ?? [];
            foreach ($acl as $role => $rechten) {
                unset($acl[$role]['kleding.view'], $acl[$role]['kleding.manage']);
            }
            DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);
        }
    }
};
