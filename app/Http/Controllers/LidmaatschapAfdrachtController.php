<?php

namespace App\Http\Controllers;

use App\Models\AfdrachtBestemming;
use App\Models\AfdrachtVrijgave;
use App\Models\LidmaatschapAfdracht;
use App\Services\AclService;
use App\Services\LidmaatschapAfdrachtService;
use App\Support\Seizoen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Afdrachten per lid op basis van het lidmaatschapspakket (sponsorcommissie en Bonboys).
 * De Bonboys-variant wordt getoond op de pagina "Afdracht Bonboys" (AfdrachtenController).
 */
class LidmaatschapAfdrachtController extends Controller
{
    public function __construct(private readonly LidmaatschapAfdrachtService $service) {}

    /**
     * Met sponsorcommissie.view het volledige overzicht; met alleen
     * sponsorcommissie.download een lijst met de PDF-downloads per seizoen.
     */
    public function sponsorcommissie(): View
    {
        $volledig = AclService::allowed('sponsorcommissie.view');
        abort_unless($volledig || AclService::allowed('sponsorcommissie.download'), 403, 'Geen toegang.');

        // Wie de afdracht niet beheert, ziet alleen vrijgegeven seizoenen
        $overzicht = $this->service->overzichtPerJaar('sponsorcommissie');
        if (!AclService::allowed('sponsorcommissie.manage')) {
            $overzicht = $overzicht->filter(fn ($rij) => $rij['vrijgegeven_op'] !== null)->values();
        }

        return view('sponsorcommissie.index', [
            'overzicht'       => $overzicht,
            'alleenDownloads' => !$volledig,
        ]);
    }

    /** Seizoen vrijgeven voor wie de afdracht alleen mag inzien/downloaden. */
    public function vrijgeven(Request $request, string $soort): RedirectResponse
    {
        $this->autoriseer($soort, true);
        $jaar = (int) $request->validate(['jaar' => 'required|integer|min:2000|max:2100'])['jaar'];

        AfdrachtVrijgave::firstOrCreate(
            ['soort' => $soort, 'jaar' => $jaar],
            ['vrijgegeven_op' => now(), 'vrijgegeven_door' => $request->user()->id],
        );

        return back()->with('success', 'Seizoen '.Seizoen::label($jaar).' vrijgegeven.');
    }

    /** Vrijgave van een seizoen intrekken. */
    public function vrijgaveIntrekken(Request $request, string $soort): RedirectResponse
    {
        $this->autoriseer($soort, true);
        $jaar = (int) $request->validate(['jaar' => 'required|integer|min:2000|max:2100'])['jaar'];

        AfdrachtVrijgave::where(['soort' => $soort, 'jaar' => $jaar])->delete();

        return back()->with('success', 'Vrijgave van seizoen '.Seizoen::label($jaar).' ingetrokken.');
    }

    /**
     * Sponsorcommissie-afdrachten vallen onder de sponsorcommissie-rechten,
     * Bonboys-afdrachten onder de financiële rechten.
     */
    private function autoriseer(string $soort, bool $bewerken): void
    {
        $groep = $soort === 'sponsorcommissie' ? 'sponsorcommissie' : 'financieel';
        abort_unless(AclService::allowed($groep.($bewerken ? '.manage' : '.view')), 403, 'Geen toegang.');
    }

    public function markeerAlles(Request $request, string $soort): RedirectResponse
    {
        $this->autoriseer($soort, true);
        $data = $request->validate([
            'jaar'           => 'required|integer|min:2000|max:2100',
            'overgemaakt_op' => 'required|date',
        ]);

        $jaar = (int) $data['jaar'];
        $open = $this->service->regelsVoorJaar($soort, $jaar)->whereNull('overgemaakt_op');

        foreach ($open as $regel) {
            LidmaatschapAfdracht::create([
                'member_id'      => $regel['member']->id,
                'soort'          => $soort,
                'jaar'           => $jaar,
                'bedrag'         => $regel['bedrag'],
                'overgemaakt_op' => $data['overgemaakt_op'],
            ]);
        }

        return back()->with('success', "{$open->count()} afdracht(en) over seizoen ".Seizoen::label($jaar)." gemarkeerd als overgemaakt.");
    }

    /** Bestemming van de afdracht over een jaar opslaan; leeg = verwijderen. */
    public function bestemming(Request $request, string $soort): RedirectResponse
    {
        $this->autoriseer($soort, true);
        $data = $request->validate([
            'jaar'       => 'required|integer|min:2000|max:2100',
            'bestemming' => 'nullable|string|max:2000',
        ]);

        $sleutel = ['soort' => $soort, 'jaar' => (int) $data['jaar']];

        if (blank($data['bestemming'] ?? null)) {
            AfdrachtBestemming::where($sleutel)->delete();

            return back()->with('success', "Bestemming voor seizoen ".Seizoen::label((int) $data['jaar'])." verwijderd.");
        }

        AfdrachtBestemming::updateOrCreate($sleutel, ['bestemming' => trim($data['bestemming'])]);

        return back()->with('success', "Bestemming voor seizoen ".Seizoen::label((int) $data['jaar'])." opgeslagen.");
    }

    /** Alle "overgemaakt"-markeringen van een jaar verwijderen. */
    public function jaarOngedaan(Request $request, string $soort): RedirectResponse
    {
        $this->autoriseer($soort, true);
        $data = $request->validate(['jaar' => 'required|integer|min:2000|max:2100']);

        $aantal = LidmaatschapAfdracht::where(['soort' => $soort, 'jaar' => (int) $data['jaar']])->delete();

        return back()->with('success', "Markering overgemaakt verwijderd voor {$aantal} afdracht(en) over seizoen ".Seizoen::label((int) $data['jaar']).".");
    }

    /**
     * PDF met de leden van een seizoen: wie meetelt voor deze afdracht en welke
     * actieve leden geen afdracht van deze soort hebben (bij sponsorcommissie:
     * die lopen via de Bonboys).
     */
    public function ledenPdf(string $soort, int $jaar): Response
    {
        $magDownloaden = $soort === 'sponsorcommissie' && AclService::allowed('sponsorcommissie.download');
        if (!$magDownloaden) {
            $this->autoriseer($soort, false);
        }
        // Niet-beheerders kunnen alleen vrijgegeven seizoenen downloaden
        if ($soort === 'sponsorcommissie' && !AclService::allowed('sponsorcommissie.manage')) {
            abort_unless(AfdrachtVrijgave::where(['soort' => $soort, 'jaar' => $jaar])->exists(), 403, 'Dit seizoen is nog niet vrijgegeven.');
        }
        abort_unless($jaar >= 2000 && $jaar <= 2100, 404);

        $regels       = $this->service->regelsVoorJaar($soort, $jaar);
        $zonder       = $this->service->ledenZonderAfdracht($soort, $jaar);
        $samenvatting = $this->service->overzichtPerJaar($soort)->firstWhere('jaar', $jaar);

        $pdf = Pdf::loadView('lidmaatschap_afdrachten.leden_pdf', [
            'soort'        => $soort,
            'jaar'         => $jaar,
            'regels'       => $regels,
            'zonder'       => $zonder,
            'samenvatting' => $samenvatting,
        ]);

        return $pdf->download("afdracht-{$soort}-leden-seizoen-".str_replace('/', '-', Seizoen::label($jaar)).'.pdf');
    }
}
