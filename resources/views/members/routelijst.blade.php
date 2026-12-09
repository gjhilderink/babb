@extends('layouts.app')
@section('title', 'Routelijst eindejaarsgeschenken — BABB Portaal')

@section('content')
@php
    $zonderAdres = $members->filter(fn ($m) => ! $m->bezorgadres);
    $metAdres    = $members->filter(fn ($m) => $m->bezorgadres);
    $zakelijk    = $metAdres->filter(fn ($m) => $m->bezorgadres['soort'] === 'Zakelijk')->count();
@endphp

<div class="flex flex-wrap justify-between items-start gap-3 mb-6">
    <div>
        <div class="flex items-center gap-3">
            <a href="{{ route('members.index') }}" class="text-gray-400 hover:text-gray-700 text-sm print:hidden">&larr; Leden</a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Routelijst eindejaarsgeschenken {{ $jaar }}</h1>
        </div>
        <p class="text-sm text-gray-500 mt-1">
            @if ($gekozen = $bestuursleden->firstWhere('id', (int) $bezorger))
                <span class="font-medium text-gray-700">Bezorger: {{ $gekozen->name }}</span> &mdash;
            @elseif ($bezorger === 'geen')
                <span class="font-medium text-gray-700">Nog geen bezorger</span> &mdash;
            @endif
            Actieve leden op {{ now()->format('d-m-Y') }}: {{ $members->count() }}
            &mdash; privéadres, of zakelijk adres als er geen privéadres is ingevuld ({{ $zakelijk }} zakelijk).
            Gesorteerd op postcode.
        </p>
    </div>
    <div class="flex flex-wrap gap-2 print:hidden">
        <form method="GET" class="w-full sm:w-auto">
            <select name="bezorger" onchange="this.form.submit()"
                    class="w-full sm:w-auto border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700">
                <option value="">Alle bezorgers</option>
                <option value="geen" @selected($bezorger === 'geen')>Nog geen bezorger</option>
                @foreach ($bestuursleden as $user)
                    <option value="{{ $user->id }}" @selected((string) $bezorger === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('members.routelijst', array_filter(['format' => 'csv', 'bezorger' => $bezorger])) }}"
           class="inline-flex items-center gap-1.5 bg-white border border-gray-300 hover:border-gray-400 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            Exporteren
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Afdrukken
        </button>
    </div>
</div>

@if ($zonderAdres->isNotEmpty())
<div class="mb-4 rounded-md bg-yellow-50 border border-yellow-200 px-4 py-3 text-sm text-yellow-800 print:hidden">
    {{ $zonderAdres->count() }} {{ $zonderAdres->count() === 1 ? 'actief lid heeft' : 'actieve leden hebben' }} geen adres;
    deze staan onderaan de lijst.
</div>
@endif

{{-- Mobiel: kaarten met bel- en navigatieknop --}}
<div class="sm:hidden print:hidden space-y-3">
    @forelse ($members as $i => $member)
    @php
        $a        = $member->bezorgadres;
        $kaartUrl = $a ? 'https://www.google.com/maps/search/?api=1&query='.urlencode(trim(($a['adres'] ?? '').', '.($a['postcode'] ?? '').' '.($a['plaats'] ?? ''), ' ,')) : null;
    @endphp
    <div class="bg-white rounded-xl shadow-sm border {{ $a ? 'border-gray-200' : 'border-yellow-300 bg-yellow-50' }} p-4">
        <div class="flex justify-between items-start gap-2">
            <div class="min-w-0">
                <span class="text-xs text-gray-400 mr-1">{{ $i + 1 }}.</span>
                <a href="{{ route('members.show', $member) }}" class="font-semibold text-bb-green-700 hover:underline">{{ $member->full_name }}</a>
                @if ($member->vervanger_naam)<div class="text-xs text-gray-500">Vervanger: {{ $member->vervanger_naam }}</div>@endif
                @if ($member->company_name)<div class="text-xs text-gray-500">{{ $member->company_name }}</div>@endif
            </div>
            @if ($member->kledingmaat)
            <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700" title="Kledingmaat">{{ $member->kledingmaat }}</span>
            @endif
        </div>

        <div class="mt-3 text-sm">
            @if ($a)
                <div class="text-gray-800">{{ $a['adres'] }}</div>
                <div class="text-gray-800">{{ $a['postcode'] }} {{ $a['plaats'] }}
                    <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium {{ $a['soort'] === 'Privé' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' }}">{{ $a['soort'] }}</span>
                </div>
            @else
                <div class="text-yellow-800 italic">Geen adres bekend</div>
            @endif
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            @if ($kaartUrl)
            <a href="{{ $kaartUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-3 py-2 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Navigeer
            </a>
            @endif
            @if ($member->phone)
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $member->phone) }}"
               class="inline-flex items-center gap-1.5 bg-white border border-gray-300 text-gray-700 text-sm font-medium px-3 py-2 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                {{ $member->phone }}
            </a>
            @endif
        </div>

        <div class="mt-3 pt-3 border-t border-gray-100 flex items-center gap-2 text-sm text-gray-500">
            Bezorger: @include('members._bezorger_select')
        </div>
    </div>
    @empty
    <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-400">Geen actieve leden gevonden.</div>
    @endforelse
</div>

{{-- Desktop en afdruk: tabel --}}
<div class="hidden sm:block print:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden print:shadow-none print:border-0 print:rounded-none">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-xs">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600 w-8">#</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Naam / bedrijf</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Adres</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Postcode</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Plaats</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Soort</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Telefoon</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Maat</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Bezorger</th>
                    <th class="px-3 py-2 text-center font-semibold text-gray-600 w-16">Bezorgd</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($members as $i => $member)
                @php $a = $member->bezorgadres; @endphp
                <tr class="align-top break-inside-avoid {{ $a ? '' : 'bg-yellow-50' }}">
                    <td class="px-3 py-2 text-gray-400">{{ $i + 1 }}</td>
                    <td class="px-3 py-2">
                        <a href="{{ route('members.show', $member) }}" class="font-medium text-bb-green-700 hover:underline print:text-gray-900">{{ $member->full_name }}</a>
                        @if ($member->vervanger_naam)<div class="text-xs text-gray-500">Vervanger: {{ $member->vervanger_naam }}</div>@endif
                        @if ($member->company_name)
                        <div class="text-xs text-gray-500">{{ $member->company_name }}</div>
                        @endif
                    </td>
                    @if ($a)
                    <td class="px-3 py-2 text-gray-800">{{ $a['adres'] }}</td>
                    <td class="px-3 py-2 text-gray-800 whitespace-nowrap">{{ $a['postcode'] }}</td>
                    <td class="px-3 py-2 text-gray-800">{{ $a['plaats'] }}</td>
                    <td class="px-3 py-2">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $a['soort'] === 'Privé' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' }}">{{ $a['soort'] }}</span>
                    </td>
                    @else
                    <td colspan="4" class="px-3 py-2 text-yellow-800 italic">Geen adres bekend</td>
                    @endif
                    <td class="px-3 py-2 text-gray-600 whitespace-nowrap">{{ $member->phone }}</td>
                    <td class="px-3 py-2 font-medium text-gray-800 whitespace-nowrap">{{ $member->kledingmaat ?: '—' }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">@include('members._bezorger_select')</td>
                    <td class="px-3 py-2 text-center"><span class="inline-block w-4 h-4 border border-gray-400 rounded-sm"></span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-4 py-8 text-center text-gray-400">Geen actieve leden gevonden.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
