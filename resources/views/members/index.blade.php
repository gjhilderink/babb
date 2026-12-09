@extends('layouts.app')
@section('title', 'Leden — BABB Portaal')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Leden</h1>
    <div class="flex flex-wrap items-center gap-2">
        {{-- Routelijst eindejaarsgeschenken --}}
        <a href="{{ route('members.routelijst') }}"
           class="inline-flex items-center gap-1.5 bg-white border border-gray-300 hover:border-gray-400 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Routelijst
        </a>

        {{-- Export --}}
        <a href="{{ route('members.export') }}"
           class="inline-flex items-center gap-1.5 bg-white border border-gray-300 hover:border-gray-400 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            Exporteren
        </a>

        {{-- Import trigger --}}
        @acl('members.manage')
        <button type="button" onclick="document.getElementById('import-panel').classList.toggle('hidden')"
                class="inline-flex items-center gap-1.5 bg-white border border-gray-300 hover:border-gray-400 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 8l5-5 5 5M12 3v12"/>
            </svg>
            Importeren
        </button>
        @endacl

        @acl('members.manage')
        <a href="{{ route('members.create') }}"
           class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            + Nieuw lid
        </a>
        @endacl
    </div>
</div>

{{-- Import panel --}}
@acl('members.manage')
<div id="import-panel" class="hidden mb-6 bg-white rounded-xl shadow-sm border border-gray-200 p-5">
    <h2 class="font-semibold text-gray-800 mb-1">Leden importeren via CSV</h2>
    <p class="text-xs text-gray-500 mb-3">
        Upload een CSV-bestand met als kolomkoppen (puntkomma als scheidingsteken):
        <code class="bg-gray-100 rounded px-1">first_name; last_name; email; phone; company_name; address; postal_code; city; country; membership_type; membership_start; membership_end; status; notes; kledingmaat; vervanger_naam</code><br>
        Bestaande leden worden bijgewerkt op basis van e-mailadres. Datumformat: dd-mm-jjjj of jjjj-mm-dd.
    </p>
    <form method="POST" action="{{ route('members.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
        @csrf
        <input type="file" name="csv_file" accept=".csv,.txt" required
               class="text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-bb-red-600 file:text-white hover:file:bg-bb-red-700 cursor-pointer">
        <button type="submit"
                class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            Importeren
        </button>
    </form>
</div>
@endacl

@php
    $sortUrl = fn(string $col) => route('members.index', array_merge(request()->except(['sort','dir','page']), [
        'sort' => $col,
        'dir'  => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc',
    ]));
    $sortIcon = function(string $col) use ($sort, $dir): string {
        if ($sort !== $col) return '<svg class="w-3 h-3 inline ml-0.5 text-gray-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4M17 8v12m0 0l4-4m-4 4l-4-4"/></svg>';
        return $dir === 'asc'
            ? '<svg class="w-3 h-3 inline ml-0.5 text-bb-green-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>'
            : '<svg class="w-3 h-3 inline ml-0.5 text-bb-green-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
    };
@endphp

<form method="GET" class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6 flex flex-wrap gap-3">
    <input type="hidden" name="sort" value="{{ $sort }}">
    <input type="hidden" name="dir"  value="{{ $dir }}">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Zoek op naam, vervanger, e-mail of bedrijf..."
           class="flex-1 min-w-0 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
    <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <option value="alle"      @selected($status === 'alle')>Alle statussen</option>
        <option value="active"    @selected($status === 'active')>Actief</option>
        <option value="inactive"  @selected($status === 'inactive')>Inactief</option>
        <option value="suspended" @selected($status === 'suspended')>Geschorst</option>
    </select>
    <select name="membership_type_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <option value="">Alle lidmaatschappen</option>
        @foreach ($membershipTypes as $type)
            <option value="{{ $type->id }}" @selected(request('membership_type_id') == $type->id)>{{ $type->name }}</option>
        @endforeach
    </select>
    <select name="korting" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <option value="">Korting: alle leden</option>
        <option value="actief" @selected(request('korting') === 'actief')>Met actieve korting</option>
        <option value="alle"   @selected(request('korting') === 'alle')>Met korting (ook gepland/verlopen)</option>
        <option value="geen"   @selected(request('korting') === 'geen')>Zonder korting</option>
    </select>
    <button type="submit" class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm px-4 py-2 rounded-lg">Zoeken</button>
    <a href="{{ route('members.index') }}" class="text-sm text-gray-500 px-3 py-2 hover:text-gray-800">Wis filters</a>
</form>

{{-- Mobile cards --}}
<div class="sm:hidden space-y-3">
    @forelse ($members as $member)
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <div class="flex justify-between items-start gap-2 mb-2">
            <div>
                <a href="{{ route('members.show', $member) }}" class="font-semibold text-bb-green-700 hover:underline leading-snug">
                    {{ $member->full_name }}
                </a>
                @if ($member->vervanger_naam)<div class="text-xs text-gray-500">Vervanger: {{ $member->vervanger_naam }}</div>@endif
            </div>
            <span class="px-2 py-0.5 rounded-full text-xs font-medium shrink-0
                {{ $member->status === 'active' ? 'bg-green-100 text-green-700' : '' }}
                {{ $member->status === 'inactive' ? 'bg-gray-100 text-gray-600' : '' }}
                {{ $member->status === 'suspended' ? 'bg-red-100 text-red-700' : '' }}">
                {{ ucfirst($member->status) }}
            </span>
        </div>
        <div class="text-sm text-gray-500 space-y-0.5">
            @if ($member->company_name)<div>{{ $member->company_name }}</div>@endif
            <div>{{ $member->email }}</div>
            <div>@include('members._lidmaatschap_cel')</div>
            <div class="flex items-center gap-1">Lid sinds @include('members._membership_start_input')</div>
            <div class="flex items-center gap-1">Kledingmaat @include('members._kledingmaat_select')</div>
            <div class="flex items-start gap-1">Privé @include('members._prive_adres_cel')</div>
            @include('members._korting_badge')
        </div>
        <div class="mt-3 flex gap-3">
            <a href="{{ route('members.show', $member) }}" class="text-xs text-bb-green-600 font-medium hover:underline">Bekijken</a>
            @acl('members.manage')
            <a href="{{ route('members.edit', $member) }}" class="text-xs text-bb-green-600 font-medium hover:underline">Bewerken</a>
            @endacl
            @acl('members.manage')
            <form method="POST" action="{{ route('members.destroy', $member) }}"
                  onsubmit="return confirm('{{ $member->full_name }} verwijderen? Dit kan niet ongedaan worden gemaakt.')">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs text-bb-red-600 font-medium hover:underline">Verwijderen</button>
            </form>
            @endacl
        </div>
    </div>
    @empty
    <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-400">Geen leden gevonden.</div>
    @endforelse
</div>

{{-- Desktop table --}}
<div class="hidden sm:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
<div class="px-4 py-2 border-b border-gray-100 text-xs text-gray-500">
    {{ $members->total() }} {{ $members->total() === 1 ? 'lid' : 'leden' }} gevonden
    @if ($members->total() > $members->perPage())
        &mdash; pagina {{ $members->currentPage() }} van {{ $members->lastPage() }}
    @endif
</div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-xs">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">
                        <a href="{{ $sortUrl('last_name') }}" class="hover:text-gray-900 inline-flex items-center gap-1">Naam {!! $sortIcon('last_name') !!}</a>
                        <span class="text-gray-300 font-normal mx-1">/</span>
                        <a href="{{ $sortUrl('company_name') }}" class="hover:text-gray-900 inline-flex items-center gap-1 font-normal">Bedrijf {!! $sortIcon('company_name') !!}</a>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Lidmaatschap</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600 hidden md:table-cell">Privéadres</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">
                        <a href="{{ $sortUrl('kledingmaat') }}" class="hover:text-gray-900 inline-flex items-center gap-1">Maat {!! $sortIcon('kledingmaat') !!}</a>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600">
                        <a href="{{ $sortUrl('status') }}" class="hover:text-gray-900 inline-flex items-center gap-1">Status {!! $sortIcon('status') !!}</a>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-600 hidden md:table-cell">
                        <a href="{{ $sortUrl('membership_start') }}" class="hover:text-gray-900 inline-flex items-center gap-1">Periode {!! $sortIcon('membership_start') !!}</a>
                    </th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($members as $member)
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-3 py-2 max-w-[18rem]">
                        <a href="{{ route('members.show', $member) }}" class="font-medium text-bb-green-700 hover:underline">{{ $member->full_name }}</a>
                        @if ($member->vervanger_naam)<div class="text-xs text-gray-500">Vervanger: {{ $member->vervanger_naam }}</div>@endif
                        <div class="text-xs text-gray-500 truncate" title="{{ $member->company_name }}{{ $member->company_name ? ' · ' : '' }}{{ $member->email }}">
                            @if ($member->company_name){{ $member->company_name }}<span class="hidden lg:inline"> · </span>@endif
                            <span class="hidden lg:inline">{{ $member->email }}</span>
                        </div>
                    </td>
                    <td class="px-3 py-2 text-gray-600 max-w-[14rem]">
                        <div class="[&_select]:max-w-[13rem] [&_select]:truncate">@include('members._lidmaatschap_cel')</div>
                        @include('members._korting_badge')
                    </td>
                    <td class="px-3 py-2 hidden md:table-cell min-w-[10rem]">@include('members._prive_adres_cel')</td>
                    <td class="px-3 py-2">@include('members._kledingmaat_select')</td>
                    <td class="px-3 py-2">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium
                            {{ $member->status === 'active' ? 'bg-green-100 text-green-700' : '' }}
                            {{ $member->status === 'inactive' ? 'bg-gray-100 text-gray-600' : '' }}
                            {{ $member->status === 'suspended' ? 'bg-red-100 text-red-700' : '' }}">
                            {{ ucfirst($member->status) }}
                        </span>
                    </td>
                    <td class="px-3 py-2 text-gray-600 hidden md:table-cell whitespace-nowrap">
                        @include('members._membership_start_input')
                        @if ($member->membership_end)
                        <div class="text-xs text-gray-500 px-1">t/m {{ $member->membership_end->format('d-m-Y') }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">
                        @acl('members.manage')
                        <a href="{{ route('members.edit', $member) }}" title="Bewerken" class="inline-block p-1 text-gray-400 hover:text-bb-green-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.536 8 18l1.464-4.536z"/></svg>
                        </a>
                        <form method="POST" action="{{ route('members.destroy', $member) }}" class="inline"
                              onsubmit="return confirm('{{ $member->full_name }} verwijderen? Dit kan niet ongedaan worden gemaakt.')">
                            @csrf @method('DELETE')
                            <button type="submit" title="Verwijderen" class="p-1 text-gray-400 hover:text-bb-red-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                        @endacl
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">Geen leden gevonden.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-gray-100">{{ $members->links() }}</div>
</div>

{{-- Mobile pagination --}}
<div class="sm:hidden mt-3">{{ $members->links() }}</div>
@endsection
