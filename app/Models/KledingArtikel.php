<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kledingartikel (bijv. "Jas met logo") met per maat een voorraad. */
class KledingArtikel extends Model
{
    protected $table = 'kleding_artikelen';

    protected $fillable = ['naam', 'omschrijving', 'actief'];

    protected $casts = ['actief' => 'boolean'];

    /** Zelfde maten als bij de leden. */
    public const MATEN = Member::KLEDINGMATEN;

    public function voorraad()
    {
        return $this->hasMany(KledingVoorraad::class);
    }

    /** Voorraad van één maat (0 als er niets is vastgelegd). */
    public function aantal(string $maat): int
    {
        return (int) ($this->voorraad->firstWhere('maat', $maat)?->aantal ?? 0);
    }

    public function totaal(): int
    {
        return (int) $this->voorraad->sum('aantal');
    }

    /** Voorraad per maat bijwerken; een leeg veld telt als 0. */
    public function zetVoorraad(array $perMaat): void
    {
        foreach (self::MATEN as $maat) {
            $aantal = (int) ($perMaat[$maat] ?? 0);

            if ($aantal === 0) {
                $this->voorraad()->where('maat', $maat)->delete();
                continue;
            }

            $this->voorraad()->updateOrCreate(['maat' => $maat], ['aantal' => $aantal]);
        }
    }
}
