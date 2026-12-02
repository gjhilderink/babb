<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nieuwe rol "sponsorcommissie" en nieuwe rechten voor de financiële pagina's
 * en de sponsorcommissie-afdracht. Bestuur houdt de toegang die het al had.
 */
return new class extends Migration
{
    private array $nieuw = ['financieel.view', 'financieel.manage', 'sponsorcommissie.view', 'sponsorcommissie.manage'];

    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'acl')->first();
        $acl = $row ? (json_decode($row->value, true) ?? []) : [];

        foreach ($this->nieuw as $key) {
            $acl['bestuur'][$key]   ??= true;
            $acl['gebruiker'][$key] ??= false;
        }

        if (!isset($acl['sponsorcommissie'])) {
            $alle = array_unique(array_merge(...array_map('array_keys', array_values($acl))));
            $acl['sponsorcommissie'] = array_fill_keys($alle, false);
            $acl['sponsorcommissie']['sponsorcommissie.view'] = true;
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
        unset($acl['sponsorcommissie']);
        foreach ($acl as $role => $rechten) {
            foreach ($this->nieuw as $key) {
                unset($acl[$role][$key]);
            }
        }

        DB::table('settings')->where('key', 'acl')->update(['value' => json_encode($acl), 'updated_at' => now()]);

        DB::table('users')->where('role', 'sponsorcommissie')->update(['role' => 'gebruiker']);
    }
};
