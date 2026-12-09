<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per jaar: welk bestuurslid het eindejaarsgeschenk bij een lid bezorgt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routelijst_bezorgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->unsignedSmallInteger('jaar');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['member_id', 'jaar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routelijst_bezorgers');
    }
};
