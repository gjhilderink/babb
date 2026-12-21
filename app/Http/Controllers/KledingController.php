<?php

namespace App\Http\Controllers;

use App\Models\KledingArtikel;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Voorraadbeheer kleding: artikelen met per maat een voorraad. */
class KledingController extends Controller
{
    public function index(Request $request): View
    {
        $toonInactief = $request->boolean('inactief');

        $artikelen = KledingArtikel::with('voorraad')
            ->when(! $toonInactief, fn ($q) => $q->where('actief', true))
            ->orderBy('naam')
            ->get();

        // Ter vergelijking: hoeveel actieve leden hebben welke maat.
        $ledenPerMaat = Member::where('status', 'active')
            ->whereNotNull('kledingmaat')
            ->selectRaw('kledingmaat, count(*) as aantal')
            ->groupBy('kledingmaat')
            ->pluck('aantal', 'kledingmaat');

        $aantalInactief = KledingArtikel::where('actief', false)->count();

        return view('kleding.index', [
            'artikelen'      => $artikelen,
            'maten'          => KledingArtikel::MATEN,
            'ledenPerMaat'   => $ledenPerMaat,
            'toonInactief'   => $toonInactief,
            'aantalInactief' => $aantalInactief,
        ]);
    }

    public function create(): View
    {
        return view('kleding.create', ['maten' => KledingArtikel::MATEN]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->valideer($request);

        DB::transaction(function () use ($data) {
            $artikel = KledingArtikel::create($data['artikel']);
            $artikel->zetVoorraad($data['voorraad']);
        });

        return redirect()->route('kleding.index')->with('success', "Artikel \"{$data['artikel']['naam']}\" toegevoegd.");
    }

    public function edit(KledingArtikel $artikel): View
    {
        $artikel->load('voorraad');

        return view('kleding.edit', ['artikel' => $artikel, 'maten' => KledingArtikel::MATEN]);
    }

    public function update(Request $request, KledingArtikel $artikel): RedirectResponse
    {
        $data = $this->valideer($request);

        DB::transaction(function () use ($artikel, $data) {
            $artikel->update($data['artikel']);
            $artikel->zetVoorraad($data['voorraad']);
        });

        return redirect()->route('kleding.index')->with('success', "Artikel \"{$artikel->naam}\" bijgewerkt.");
    }

    public function destroy(KledingArtikel $artikel): RedirectResponse
    {
        $artikel->delete();

        return redirect()->route('kleding.index')->with('success', "Artikel \"{$artikel->naam}\" verwijderd.");
    }

    /** Voorraad van alle getoonde artikelen in één keer opslaan vanuit het overzicht. */
    public function updateVoorraad(Request $request): RedirectResponse
    {
        $request->validate([
            'voorraad'     => 'required|array',
            'voorraad.*'   => 'array',
            'voorraad.*.*' => 'nullable|integer|min:0|max:100000',
        ], [
            'voorraad.*.*.integer' => 'Voorraad moet een heel getal zijn.',
            'voorraad.*.*.min'     => 'Voorraad kan niet negatief zijn.',
        ]);

        DB::transaction(function () use ($request) {
            $artikelen = KledingArtikel::whereIn('id', array_keys($request->input('voorraad')))->get();
            foreach ($artikelen as $artikel) {
                $artikel->zetVoorraad($request->input("voorraad.{$artikel->id}", []));
            }
        });

        return back()->with('success', 'Voorraad opgeslagen.');
    }

    private function valideer(Request $request): array
    {
        $request->validate([
            'naam'         => 'required|string|max:255',
            'omschrijving' => 'nullable|string',
            'voorraad'     => 'nullable|array',
            'voorraad.*'   => 'nullable|integer|min:0|max:100000',
        ], [
            'voorraad.*.integer' => 'Voorraad moet een heel getal zijn.',
            'voorraad.*.min'     => 'Voorraad kan niet negatief zijn.',
        ]);

        return [
            'artikel' => [
                'naam'         => $request->input('naam'),
                'omschrijving' => $request->input('omschrijving'),
                'actief'       => $request->boolean('actief'),
            ],
            'voorraad' => $request->input('voorraad', []),
        ];
    }
}
