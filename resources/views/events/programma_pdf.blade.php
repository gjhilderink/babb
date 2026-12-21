{{--
    PDF: programma van een evenement, per dag. Met $metKosten ook de kosten
    per onderdeel, per dag en in totaal. Daaronder de openstaande taken en,
    in de versie met kosten, de begroting.
--}}
@php
    $euro = fn ($b) => '€ '.number_format((float) $b, 2, ',', '.');
    $meerdereDagen = $programmaPerDag->count() > 1 || $event->isMeerdaags();
    $kolommen = $metKosten ? 4 : 3;
    $deelnemers = $event->deelnemersVoorKosten();
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Programma – {{ $event->title }}</title>
    <style>
        @page { margin: 32px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .logo { margin-bottom: 14px; }
        .logo img { max-height: 60px; max-width: 200px; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #4d8a18; }
        .sub { color: #6b7280; font-size: 11px; margin-bottom: 2px; }
        .beschrijving { margin: 10px 0 0; color: #374151; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .dag td { background: #f0fdf4; color: #3d6e13; font-weight: bold; font-size: 14px; padding: 9px 8px; border-bottom: 2px solid #5ea31f; }
        .dagnr { background: #5ea31f; color: #fff; font-size: 10px; padding: 2px 6px; border-radius: 3px; margin-right: 6px; }
        tr.dag { page-break-after: avoid; }
        .dag .r { color: #6b7280; font-weight: normal; }
        td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tr { page-break-inside: avoid; }
        .tijd { width: 90px; font-weight: bold; white-space: nowrap; }
        .onderdeel { font-weight: bold; }
        .klein { color: #6b7280; font-size: 10px; margin-top: 2px; }
        .locatie { width: 150px; color: #4b5563; }
        .r { text-align: right; white-space: nowrap; }
        .totaal td { font-weight: bold; border-top: 2px solid #d1d5db; border-bottom: none; padding-top: 9px; }
        .leeg { color: #9ca3af; font-style: italic; margin-top: 18px; }
        .taken-kop { font-size: 14px; color: #3d6e13; margin: 28px 0 0; padding-bottom: 4px; border-bottom: 2px solid #5ea31f; }
        .taken { margin-top: 0; }
        .taken th { background: #f9fafb; text-align: left; padding: 6px 8px; font-size: 10px; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
        .vinkje { display: inline-block; width: 9px; height: 9px; border: 1px solid #6b7280; }
        .te-laat { color: #dc2626; font-weight: bold; }
        .begroting { width: 60%; margin-top: 0; page-break-inside: avoid; }
        .begroting td { padding: 6px 8px; }
        .totaal-licht td { font-weight: bold; border-bottom: none; }
        .plus { color: #15803d; }
        .min { color: #dc2626; }
        .footer { margin-top: 24px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
    @if ($logo)
    <div class="logo"><img src="{{ $logo }}" alt="Logo"></div>
    @endif
    <h1>{{ $event->title }}</h1>
    <div class="sub">
        @if ($event->isMeerdaags())
            {{ $event->event_date->translatedFormat('j F Y') }} t/m {{ $event->event_end->translatedFormat('j F Y') }}
        @else
            {{ ucfirst($event->event_date->translatedFormat('l j F Y')) }},
            {{ $event->event_date->format('H:i') }}@if ($event->event_end) – {{ $event->event_end->format('H:i') }}@endif
        @endif
    </div>
    @if ($event->location)
        <div class="sub">{{ $event->location }}</div>
    @endif
    @if ($event->description)
        <p class="beschrijving">{{ $event->description }}</p>
    @endif

    @if ($programmaPerDag->isEmpty())
        <div class="leeg">Er is nog geen programma vastgelegd.</div>
    @else
    <table>
        @foreach ($programmaPerDag as $dag => $items)
            @if (! $loop->first)
            <tr><td colspan="{{ $kolommen }}" style="border:none; padding:0; height:14px"></td></tr>
            @endif
            <tr class="dag">
                <td colspan="{{ $metKosten ? $kolommen - 1 : $kolommen }}">
                    @if ($meerdereDagen)<span class="dagnr">Dag {{ $loop->iteration }}</span>@endif
                    {{ ucfirst(\Illuminate\Support\Carbon::parse($dag)->translatedFormat('l j F Y')) }}
                </td>
                @if ($metKosten)
                @php $dagKosten = $event->programmaKosten($items); @endphp
                <td class="r">{{ $dagKosten > 0 ? $euro($dagKosten) : '' }}</td>
                @endif
            </tr>
            @foreach ($items as $item)
            <tr>
                <td class="tijd">
                    {{ $item->startTijdKort() }}@if ($item->eindTijdKort()) – {{ $item->eindTijdKort() }}@endif
                </td>
                <td>
                    <div class="onderdeel">{{ $item->onderdeel }}</div>
                    @if ($item->toelichting)
                        <div class="klein">{{ $item->toelichting }}</div>
                    @endif
                </td>
                <td class="locatie">{{ $item->locatie }}</td>
                @if ($metKosten)
                <td class="r">
                    @if ($item->kosten !== null)
                        {{ $euro($item->regelTotaal($deelnemers)) }}
                        <div class="klein">
                            @if ($item->isPerDeelnemer())
                                {{ $euro($item->kosten) }} p.p. × {{ $deelnemers }}
                            @else
                                eenmalig
                            @endif
                        </div>
                    @endif
                </td>
                @endif
            </tr>
            @endforeach
        @endforeach
        @if ($metKosten)
        <tr class="totaal">
            <td colspan="3">
                Totaal programma
                @if ($event->programma->contains(fn ($p) => $p->isPerDeelnemer() && $p->kosten !== null))
                    <span class="klein" style="font-weight:normal">(per deelnemer gerekend met {{ $deelnemers }} deelnemers)</span>
                @endif
            </td>
            <td class="r">{{ $euro($event->totalProgrammaKosten()) }}</td>
        </tr>
        @endif
    </table>
    @endif

    {{-- Openstaande taken --}}
    <h2 class="taken-kop">Openstaande taken ({{ $openTaken->count() }})</h2>
    @if ($openTaken->isEmpty())
        <div class="leeg">Er zijn geen openstaande taken.</div>
    @else
    <table class="taken">
        <thead>
            <tr>
                <th style="width:18px"></th>
                <th>Taak</th>
                <th>Wie</th>
                <th>Deadline</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($openTaken as $taak)
            <tr>
                <td><span class="vinkje"></span></td>
                <td>{{ $taak->description }}</td>
                <td>{{ $taak->assigned_to ?: '—' }}</td>
                <td class="{{ $taak->due_date?->isPast() ? 'te-laat' : '' }}" style="white-space:nowrap">
                    {{ $taak->due_date ? $taak->due_date->translatedFormat('D j M Y') : '—' }}
                </td>
                <td>{{ ucfirst($taak->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Begroting (alleen in de versie met kosten) --}}
    @if ($metKosten)
    @php
        $begroting   = $event->budget !== null ? (float) $event->budget : null;
        $geraamd     = $event->totalProgrammaKosten();
        $werkelijk   = $event->totalCosts();
        $verschil    = fn ($b) => '<span class="'.($b < 0 ? 'min' : 'plus').'">'.($b < 0 ? '− ' : '').e($euro(abs($b))).'</span>';
    @endphp
    <h2 class="taken-kop">Begroting</h2>
    <table class="begroting">
        <tr>
            <td>Begroting</td>
            <td class="r">{{ $begroting !== null ? $euro($begroting) : 'Niet ingesteld' }}</td>
        </tr>
        <tr>
            <td>Geraamde kosten programma</td>
            <td class="r">{{ $euro($geraamd) }}</td>
        </tr>
        <tr>
            <td>Werkelijke kosten <span class="klein">(vastgelegde kostenposten)</span></td>
            <td class="r">{{ $euro($werkelijk) }}</td>
        </tr>
        @if ($begroting !== null)
        <tr class="totaal">
            <td>Ruimte na programma <span class="klein" style="font-weight:normal">(begroting − programma)</span></td>
            <td class="r">{!! $verschil($begroting - $geraamd) !!}</td>
        </tr>
        <tr class="totaal-licht">
            <td>Resterend na werkelijke kosten <span class="klein">(begroting − werkelijk)</span></td>
            <td class="r">{!! $verschil($begroting - $werkelijk) !!}</td>
        </tr>
        @endif
    </table>
    @endif

    <div class="footer">Gegenereerd op {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
