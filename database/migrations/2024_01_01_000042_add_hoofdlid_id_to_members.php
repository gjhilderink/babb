<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // Extra lid op het abonnement van een ander lid (het hoofdlid, dat de factuur krijgt)
            $table->foreignId('hoofdlid_id')->nullable()->after('membership_type_id')
                ->constrained('members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hoofdlid_id');
        });
    }
};
