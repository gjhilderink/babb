{{--
    PDF: leden van een seizoen die meetellen voor de afdracht ($soort) en de
    actieve leden zonder afdracht van deze soort ($zonder).
--}}
@use('App\Support\Seizoen')
@php
    $euro = fn ($b) => '€ '.number_format($b, 2, ',', '.');
    $naam = ['sponsorcommissie' => 'sponsorcommissie', 'bonboys' => 'Bonboys'][$soort];
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Afdracht {{ $naam }} – seizoen {{ Seizoen::label($jaar) }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 14px; margin: 24px 0 4px; }
        .sub { color: #6b7280; font-size: 10px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background: #f9fafb; text-align: left; padding: 6px 8px; font-size: 10px; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
        td { padding: 5px 8px; border-bottom: 1px solid #f3f4f6; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #e5e7eb; }
        .samenvatting td { border: none; padding: 2px 8px 2px 0; }
        .leeg { color: #9ca3af; font-style: italic; padding: 8px 0; }
        .footer { margin-top: 24px; color: #9ca3af; font-size: 9px; }
    </style>
</head>
<body>
    <h1>Afdracht {{ $naam }}</h1>
    <div class="sub">Seizoen {{ Seizoen::label($jaar) }} ({{ Seizoen::begin($jaar)->format('d-m-Y') }} t/m {{ Seizoen::eind($jaar)->format('d-m-Y') }})</div>

    @if ($samenvatting)
    <table class="samenvatting" style="width:auto">
        <tr><td>Leden die meetellen</td><td class="r">{{ $samenvatting['aantal'] }}</td></tr>
        <tr><td>Leden zonder afdracht {{ $naam }}</td><td class="r">{{ $zonder->count() }}</td></tr>
        <tr><td>Totaal</td><td class="r">{{ $euro($samenvatting['totaal']) }}</td></tr>
        @if ($soort === 'bonboys' && $samenvatting['reservering'] > 0)
        <tr><td>Reservering</td><td class="r">− {{ $euro($samenvatting['reservering']) }}</td></tr>
        <tr><td>Af te dragen</td><td class="r">{{ $euro($samenvatting['af_te_dragen']) }}</td></tr>
        @endif
        <tr><td>Overgemaakt</td><td class="r">{{ $euro($samenvatting['overgemaakt']) }}</td></tr>
        <tr><td>Nog over te maken</td><td class="r">{{ $euro($samenvatting['open']) }}</td></tr>
    </table>
    @endif

    <h2>Telt mee voor de afdracht {{ $naam }} ({{ $regels->count() }})</h2>
    @if ($regels->isEmpty())
        <div class="leeg">Geen leden.</div>
    @else
    <table>
        <thead>
            <tr>
                <th style="width:24px">#</th>
                <th>Lid</th>
                <th>Bedrijf</th>
                <th>Pakket</th>
                <th class="r">Bedrag</th>
                <th>Overgemaakt</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($regels as $i => $regel)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $regel['member']->last_name }}, {{ $regel['member']->first_name }}</td>
                <td>{{ $regel['member']->company_name }}</td>
                <td>{{ $regel['pakket'] }}</td>
                <td class="r">{{ $euro($regel['bedrag']) }}</td>
                <td>{{ $regel['overgemaakt_op']?->format('d-m-Y') ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td></td><td colspan="3">Totaal</td><td class="r">{{ $euro($regels->sum('bedrag')) }}</td><td></td></tr>
        </tfoot>
    </table>
    @endif

    <h2>Geen afdracht {{ $naam }}@if ($soort === 'sponsorcommissie') – loopt via de Bonboys @endif ({{ $zonder->count() }})</h2>
    @if ($zonder->isEmpty())
        <div class="leeg">Geen leden.</div>
    @else
    <table>
        <thead>
            <tr>
                <th style="width:24px">#</th>
                <th>Lid</th>
                <th>Bedrijf</th>
                <th>Pakket</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($zonder as $i => $member)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $member->last_name }}, {{ $member->first_name }}</td>
                <td>{{ $member->company_name }}</td>
                <td>{{ $member->membershipType?->name ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">Gegenereerd op {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
