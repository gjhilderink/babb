@extends('layouts.app')
@section('title', 'Kleding — BABB Portaal')

@section('content')
@php $magBeheren = \App\Services\AclService::allowed('kleding.manage'); @endphp

<div class="flex flex-wrap justify-between items-center gap-3 mb-2">
    <h1 class="text-2xl font-bold text-gray-900">Kledingvoorraad</h1>
    <div class="flex flex-wrap gap-2">
        @if ($aantalInactief > 0)
            <a href="{{ route('kleding.index', $toonInactief ? [] : ['inactief' => 1]) }}"
               class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg">
                {{ $toonInactief ? 'Verberg inactieve artikelen' : "Toon inactieve artikelen ($aantalInactief)" }}
            </a>
        @endif
        @if ($magBeheren)
        <a href="{{ route('kleding.create') }}"
           class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            + Nieuw artikel
        </a>
        @endif
    </div>
</div>
<p class="text-sm text-gray-500 mb-6">
    Voorraad per artikel en maat.
    @if ($magBeheren) Pas de aantallen direct in de tabel aan en klik op "Voorraad opslaan". @endif
</p>

@if ($artikelen->isEmpty())
    <div class="bg-white rounded-xl border border-gray-200 p-10 text-center text-gray-400">
        Nog geen kledingartikelen.
        @if ($magBeheren)
            <a href="{{ route('kleding.create') }}" class="text-bb-green-600 hover:underline ml-1">Voeg bijvoorbeeld "Jas met logo" toe.</a>
        @endif
    </div>
@else
<form method="POST" action="{{ route('kleding.voorraad') }}">
    @csrf @method('PUT')

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Artikel</th>
                        @foreach ($maten as $maat)
                            <th class="px-2 py-3 text-center font-semibold text-gray-600 w-20">{{ $maat }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-right font-semibold text-gray-600">Totaal</th>
                        @if ($magBeheren)<th class="px-4 py-3"></th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($artikelen as $artikel)
                    <tr class="hover:bg-gray-50 {{ $artikel->actief ? '' : 'opacity-60' }}">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">
                                {{ $artikel->naam }}
                                @unless ($artikel->actief)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Inactief</span>
                                @endunless
                            </div>
                            @if ($artikel->omschrijving)
                                <div class="text-xs text-gray-500">{{ $artikel->omschrijving }}</div>
                            @endif
                        </td>
                        @foreach ($maten as $maat)
                            @php $aantal = $artikel->aantal($maat); @endphp
                            <td class="px-2 py-2 text-center">
                                @if ($magBeheren)
                                    <input type="number" min="0" step="1"
                                           name="voorraad[{{ $artikel->id }}][{{ $maat }}]"
                                           value="{{ old("voorraad.{$artikel->id}.{$maat}", $aantal ?: '') }}"
                                           placeholder="0"
                                           aria-label="{{ $artikel->naam }} maat {{ $maat }}"
                                           class="w-16 border rounded-lg px-2 py-1.5 text-sm text-center tabular-nums {{ $aantal === 0 ? 'border-gray-200 bg-gray-50' : 'border-gray-300' }}">
                                @else
                                    <span class="tabular-nums {{ $aantal === 0 ? 'text-gray-300' : 'font-medium text-gray-800' }}">{{ $aantal }}</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $artikel->totaal() }}</td>
                        @if ($magBeheren)
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('kleding.edit', $artikel) }}" class="text-xs text-bb-green-600 hover:underline">Bewerken</a>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <td class="px-4 py-3 font-semibold text-gray-700">Totaal per maat</td>
                        @foreach ($maten as $maat)
                            <td class="px-2 py-3 text-center font-semibold tabular-nums">
                                {{ $artikelen->sum(fn ($a) => $a->aantal($maat)) }}
                            </td>
                        @endforeach
                        <td class="px-4 py-3 text-right font-bold tabular-nums">{{ $artikelen->sum(fn ($a) => $a->totaal()) }}</td>
                        @if ($magBeheren)<td></td>@endif
                    </tr>
                    <tr class="text-gray-500">
                        <td class="px-4 py-2 text-xs" title="Actieve leden met deze kledingmaat in hun gegevens">Actieve leden met deze maat</td>
                        @foreach ($maten as $maat)
                            <td class="px-2 py-2 text-center text-xs tabular-nums">{{ $ledenPerMaat[$maat] ?? 0 }}</td>
                        @endforeach
                        <td class="px-4 py-2 text-right text-xs tabular-nums">{{ $ledenPerMaat->sum() }}</td>
                        @if ($magBeheren)<td></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    @if ($magBeheren)
    <div class="flex justify-end mt-4">
        <button type="submit" class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
            Voorraad opslaan
        </button>
    </div>
    @endif
</form>
@endif
@endsection
