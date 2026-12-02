<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Taken vallen voortaan onder de ACL (tasks.view / tasks.manage).
 * Bestuur en gebruiker houden hun huidige toegang; sponsorcommissie
 * krijgt het pas als de beheerder het aanzet.
 */
return new class extends Migration
{
    private array $keys = ['tasks.view', 'tasks.manage'];

    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'acl')->first();
        $acl = $row ? (json_decode($row->value, true) ?? []) : [];

        foreach ($this->keys as $key) {
            $acl['bestuur'][$key]          ??= true;
            $acl['gebruiker'][$key]        ??= true;
            $acl['sponsorcommissie'][$key] ??= false;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'acl'],
            ['value' => json_encode($acl), 'updated_at' => now()] + ($row ? [] : ['created_at' => now()]),
        );
    }

    public function down(): void
    {
        $row = DB::table('settings')->where('key', 'acl')->first();
        if (!$row) return;

        $acl = json_decode($row->value, true) ?? [];
        foreach ($acl as $role => $rechten) {
            foreach ($this->keys as $key) {
                unset($acl[$role][$key]);
            }
        }

        DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);
    }
};
