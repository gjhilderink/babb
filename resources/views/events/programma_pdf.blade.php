{{--
    PDF: programma van een evenement, per dag. Met $metKosten ook de kosten
    per onderdeel, per dag en in totaal.
--}}
@php
    $euro = fn ($b) => '€ '.number_format((float) $b, 2, ',', '.');
    $meerdereDagen = $programmaPerDag->count() > 1 || $event->isMeerdaags();
    $kolommen = $metKosten ? 4 : 3;
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Programma – {{ $event->title }}</title>
    <style>
        @page { margin: 32px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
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
        .footer { margin-top: 24px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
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
                <td class="r">{{ $items->sum('kosten') > 0 ? $euro($items->sum('kosten')) : '' }}</td>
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
                <td class="r">{{ $item->kosten !== null ? $euro($item->kosten) : '' }}</td>
                @endif
            </tr>
            @endforeach
        @endforeach
        @if ($metKosten)
        <tr class="totaal">
            <td colspan="3">Totaal programma</td>
            <td class="r">{{ $euro($event->totalProgrammaKosten()) }}</td>
        </tr>
        @endif
    </table>
    @endif

    <div class="footer">Gegenereerd op {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
