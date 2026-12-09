<?php

namespace App\Services;

use App\Models\AfdrachtBestemming;
use App\Models\AfdrachtVrijgave;
use App\Models\LidmaatschapAfdracht;
use App\Models\Member;
use App\Models\Reservering;
use App\Support\Seizoen;
use Illuminate\Support\Collection;

/**
 * Een "jaar" is hier een seizoen (1 september t/m 31 augustus), aangeduid met
 * het startjaar: 2026 = seizoen 26/27. Zie App\Support\Seizoen.
 *
 * Berekent per jaar welke actieve leden welke afdracht verschuldigd zijn,
 * op basis van het pakket (met eventuele jaarprijzen) en de vastgelegde
 * "overgemaakt"-registraties.
 */
class LidmaatschapAfdrachtService
{
    /** Soort afdracht => kolom op membership_types / membership_type_prijzen. */
    public const SOORTEN = [
        'sponsorcommissie' => 'afdracht_sponsorcommissie',
        'bonboys'          => 'afdracht_bonboys',
    ];

    public static function kolom(string $soort): string
    {
        return self::SOORTEN[$soort] ?? throw new \InvalidArgumentException("Onbekende soort afdracht: {$soort}");
    }

    /**
     * Totalen en "overgemaakt"-status per jaar voor één soort afdracht, nieuwste jaar eerst.
     *
     * Bij Bonboys gaat de reservering van dat jaar eraf: af_te_dragen = totaal - reservering.
     * De reservering wordt ook afgetrokken van wat per lid als overgemaakt is vastgelegd,
     * zodat "overgemaakt" en "open" samen precies het af te dragen bedrag zijn.
     */
    public function overzichtPerJaar(string $soort): Collection
    {
        $reserveringen = $soort === 'bonboys'
            ? Reservering::pluck('bedrag', 'jaar')->map(fn ($b) => (float) $b)
            : collect();

        $bestemmingen = AfdrachtBestemming::where('soort', $soort)->pluck('bestemming', 'jaar');
        $vrijgaven    = AfdrachtVrijgave::where('soort', $soort)->get()->keyBy('jaar');

        return collect($this->jaren($soort))->map(function (int $j) use ($soort, $reserveringen, $bestemmingen, $vrijgaven) {
            $r = $this->regelsVoorJaar($soort, $j);

            $totaal          = (float) $r->sum('bedrag');
            $reservering     = $reserveringen->get($j, 0.0);
            $afTeDragen      = max(0.0, $totaal - $reservering);
            $overgemaaktBruto = (float) $r->whereNotNull('overgemaakt_op')->sum('bedrag');
            $overgemaakt     = min($afTeDragen, max(0.0, $overgemaaktBruto - $reservering));

            return [
                'jaar'        => $j,
                'aantal'      => $r->count(),
                'totaal'      => $totaal,
                'reservering' => $reservering,
                'af_te_dragen' => $afTeDragen,
                'overgemaakt' => $overgemaakt,
                'open'        => $afTeDragen - $overgemaakt,
                'open_aantal' => $r->whereNull('overgemaakt_op')->count(),
                // Datum waarop het jaar (laatste lid) is overgemaakt
                'overgemaakt_op' => $r->pluck('overgemaakt_op')->filter()->max(),
                'bestemming'     => $bestemmingen->get($j),
                // Moment waarop het seizoen is vrijgegeven (null = alleen zichtbaar voor beheerders)
                'vrijgegeven_op' => $vrijgaven->get($j)?->vrijgegeven_op,
                // Leden die als overgemaakt zijn vastgelegd, met bedrag en datum (voor de uitklapregel)
                'gemarkeerd'        => $r->whereNotNull('overgemaakt_op')->values(),
                'overgemaakt_bruto' => $overgemaaktBruto,
            ];
        });
    }

    /**
     * Regels (lid, pakket, bedrag, overgemaakt_op) voor een jaar.
     *
     * Alleen leden die in dat seizoen lid waren tellen mee (zie lidInSeizoen) en
     * het pakket moet in dat jaar een afdracht van deze soort hebben. Leden met een
     * vastgelegde afdracht in dat jaar tellen altijd mee, met het vastgelegde bedrag.
     */
    /**
     * Verwachte contributie-inkomsten in een jaar: de pakketprijs van dat jaar
     * voor elk actief lid van wie het lidmaatschap het jaar overlapt (excl. BTW,
     * zonder tijdelijke kortingen).
     *
     * @return array{aantal:int, totaal:float}
     */
    public function contributiesVoorJaar(int $jaar): array
    {
        $leden = $this->ledenInSeizoen($jaar)->filter(fn (Member $m) => $m->membershipType !== null);

        return [
            'aantal' => $leden->count(),
            'totaal' => (float) $leden->sum(fn (Member $m) => $m->membershipType->prijsVoorJaar($jaar)),
        ];
    }

    /**
     * Was een lid in het seizoen lid? Het lidmaatschap (start/einde) moet het seizoen
     * overlappen. Een lid dat nu niet actief is telt mee voor de seizoenen tot en met
     * zijn einddatum; zonder einddatum weten we niet wanneer het lidmaatschap stopte
     * en telt het lid alleen mee zolang het actief is.
     */
    private function lidInSeizoen($query, int $jaar)
    {
        [$begin, $eind] = Seizoen::periode($jaar);

        return $query
            ->where(fn ($q) => $q->whereNull('membership_start')->orWhere('membership_start', '<=', $eind))
            ->where(fn ($q) => $q->whereNull('membership_end')->orWhere('membership_end', '>=', $begin))
            ->where(fn ($q) => $q->where('status', 'active')->orWhereNotNull('membership_end'));
    }

    /** Leden van wie het lidmaatschap het seizoen overlapt (zie lidInSeizoen), gesorteerd op achternaam. */
    public function ledenInSeizoen(int $jaar): Collection
    {
        return Member::with('membershipType.prijzen')
            ->where(fn ($q) => $this->lidInSeizoen($q, $jaar))
            ->get()
            ->sortBy(fn (Member $m) => mb_strtolower($m->last_name.' '.$m->first_name))
            ->values();
    }

    /** Leden in het seizoen die niet meetellen voor deze soort afdracht. */
    public function ledenZonderAfdracht(string $soort, int $jaar): Collection
    {
        $metAfdracht = $this->regelsVoorJaar($soort, $jaar)->pluck('member.id');

        return $this->ledenInSeizoen($jaar)
            ->reject(fn (Member $m) => $metAfdracht->contains($m->id) || $m->hoofdlid_id)
            ->values();
    }

    public function regelsVoorJaar(string $soort, int $jaar): Collection
    {
        $kolom = self::kolom($soort);

        $vastgelegd = LidmaatschapAfdracht::with('member.membershipType.prijzen')
            ->where('soort', $soort)
            ->where('jaar', $jaar)
            ->get()
            ->keyBy('member_id');

        // Pakket heeft een afdracht in dit jaar: via een jaarbedrag, of zonder jaarbedrag via het standaardbedrag
        $leden = Member::with('membershipType.prijzen')
            ->where(fn ($q) => $this->lidInSeizoen($q, $jaar))
            ->whereHas('membershipType', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('prijzen', fn ($p) => $p->where('jaar', $jaar)->where($kolom, '>', 0))
                ->orWhere(fn ($q) => $q
                    ->where($kolom, '>', 0)
                    ->whereDoesntHave('prijzen', fn ($p) => $p->where('jaar', $jaar)->whereNotNull($kolom)))))
            ->get()
            ->keyBy('id');

        foreach ($vastgelegd as $memberId => $afdracht) {
            $member = $afdracht->member;
            if (! $leden->has($memberId) && $member && ! $member->trashed()) {
                $leden->put($memberId, $member);
            }
        }

        return $leden
            ->map(function (Member $member) use ($vastgelegd, $soort, $jaar) {
                $afdracht = $vastgelegd->get($member->id);

                return [
                    'member'         => $member,
                    'pakket'         => $member->membershipType?->name,
                    'bedrag'         => $afdracht
                        ? (float) $afdracht->bedrag
                        : ($member->membershipType?->afdrachtVoorJaar($jaar, $soort) ?? 0.0),
                    'overgemaakt_op' => $afdracht?->overgemaakt_op,
                ];
            })
            ->sortBy(fn ($r) => mb_strtolower($r['member']->last_name.' '.$r['member']->first_name))
            ->values();
    }

    /** Seizoenen (startjaar) vanaf de eerste lidmaatschapsstart of vastlegging t/m het huidige seizoen (max. 15), nieuwste eerst. */
    public function jaren(string $soort): array
    {
        $huidig     = Seizoen::huidig();
        $eersteLid  = Member::whereNotNull('membership_start')->min('membership_start');
        $kandidaten = array_filter([
            $huidig,
            $eersteLid ? Seizoen::vanDatum($eersteLid) : null,
            LidmaatschapAfdracht::where('soort', $soort)->min('jaar'),
            $soort === 'bonboys' ? Reservering::min('jaar') : null,
        ]);

        return range($huidig, max((int) min($kandidaten), $huidig - 15));
    }
}
