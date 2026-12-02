<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nieuw recht membership_types.view (pakketten alleen inzien).
 * Rollen die pakketten mochten beheren, krijgen ook inzage.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'acl')->first();
        if (!$row) return;

        $acl = json_decode($row->value, true) ?? [];
        foreach ($acl as $role => $rechten) {
            $acl[$role]['membership_types.view'] ??= (bool) ($rechten['membership_types.manage'] ?? false);
        }

        DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);
    }

    public function down(): void
    {
        $row = DB::table('settings')->where('key', 'acl')->first();
        if (!$row) return;

        $acl = json_decode($row->value, true) ?? [];
        foreach ($acl as $role => $rechten) {
            unset($acl[$role]['membership_types.view']);
        }

        DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);
    }
};
