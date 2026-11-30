{{--
    PDF: leden van een seizoen die meetellen voor de afdracht ($soort) en leden
    die via de andere afdracht ($andereSoort) lopen.
--}}
@use('App\Support\Seizoen')
@php
    $euro   = fn ($b) => '€ '.number_format($b, 2, ',', '.');
    $naam   = ['sponsorcommissie' => 'sponsorcommissie', 'bonboys' => 'Bonboys'];
    $inBeide = $regels->pluck('member.id')->intersect($andereRegels->pluck('member.id'));
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Afdracht {{ $naam[$soort] }} – seizoen {{ Seizoen::label($jaar) }}</title>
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
    <h1>Afdracht {{ $naam[$soort] }}</h1>
    <div class="sub">Seizoen {{ Seizoen::label($jaar) }} ({{ Seizoen::begin($jaar)->format('d-m-Y') }} t/m {{ Seizoen::eind($jaar)->format('d-m-Y') }})</div>

    @if ($samenvatting)
    <table class="samenvatting" style="width:auto">
        <tr><td>Leden die meetellen</td><td class="r">{{ $samenvatting['aantal'] }}</td></tr>
        <tr><td>Totaal</td><td class="r">{{ $euro($samenvatting['totaal']) }}</td></tr>
        @if ($soort === 'bonboys' && $samenvatting['reservering'] > 0)
        <tr><td>Reservering</td><td class="r">− {{ $euro($samenvatting['reservering']) }}</td></tr>
        <tr><td>Af te dragen</td><td class="r">{{ $euro($samenvatting['af_te_dragen']) }}</td></tr>
        @endif
        <tr><td>Overgemaakt</td><td class="r">{{ $euro($samenvatting['overgemaakt']) }}</td></tr>
        <tr><td>Nog over te maken</td><td class="r">{{ $euro($samenvatting['open']) }}</td></tr>
    </table>
    @endif

    @foreach ([
        ['titel' => 'Telt mee voor de afdracht '.$naam[$soort], 'regels' => $regels],
        ['titel' => 'Loopt via de '.$naam[$andereSoort], 'regels' => $andereRegels],
    ] as $blok)
        <h2>{{ $blok['titel'] }} ({{ $blok['regels']->count() }})</h2>
        @if ($blok['regels']->isEmpty())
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
                @foreach ($blok['regels'] as $i => $regel)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $regel['member']->last_name }}, {{ $regel['member']->first_name }}@if ($inBeide->contains($regel['member']->id)) *@endif</td>
                    <td>{{ $regel['member']->company_name }}</td>
                    <td>{{ $regel['pakket'] }}</td>
                    <td class="r">{{ $euro($regel['bedrag']) }}</td>
                    <td>{{ $regel['overgemaakt_op']?->format('d-m-Y') ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td></td><td colspan="3">Totaal</td><td class="r">{{ $euro($blok['regels']->sum('bedrag')) }}</td><td></td></tr>
            </tfoot>
        </table>
        @endif
    @endforeach

    @if ($inBeide->isNotEmpty())
        <div class="sub" style="margin-top:12px">* Lid staat in beide lijsten: het pakket heeft zowel een afdracht sponsorcommissie als Bonboys.</div>
    @endif

    <div class="footer">Gegenereerd op {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
