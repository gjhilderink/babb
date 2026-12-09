@php $heeftPriveAdres = $member->prive_adres || $member->prive_postcode || $member->prive_stad; @endphp
@if (\App\Services\AclService::allowed('members.manage'))
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = ! open" title="Privéadres wijzigen"
            class="text-left text-sm rounded-lg px-1 py-0.5 border border-transparent hover:border-gray-300 {{ $heeftPriveAdres ? 'text-gray-700' : 'text-gray-400' }}">
        @if ($heeftPriveAdres)
            <span class="block leading-tight">{{ $member->prive_adres }}</span>
            <span class="block text-xs text-gray-500 leading-tight">{{ $member->prive_postcode }} {{ $member->prive_stad }}</span>
        @else
            + Privéadres
        @endif
    </button>
    <form x-show="open" x-cloak
          method="POST" action="{{ route('members.prive-adres', $member) }}"
          class="mt-1 w-64 bg-white border border-gray-200 rounded-lg shadow-sm p-2 space-y-2">
        @csrf @method('PATCH')
        <input type="text" name="prive_adres" value="{{ $member->prive_adres }}" placeholder="Straat en huisnummer" maxlength="255"
               class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        <div class="flex gap-2">
            <input type="text" name="prive_postcode" value="{{ $member->prive_postcode }}" placeholder="Postcode" maxlength="20"
                   class="w-24 border border-gray-300 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
            <input type="text" name="prive_stad" value="{{ $member->prive_stad }}" placeholder="Plaats" maxlength="255"
                   class="flex-1 min-w-0 border border-gray-300 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" @click="open = false" class="text-sm text-gray-500 px-2 py-1 hover:text-gray-800">Annuleren</button>
            <button type="submit" class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm px-3 py-1 rounded-lg">Opslaan</button>
        </div>
    </form>
</div>
@elseif ($heeftPriveAdres)
    <span class="block text-sm text-gray-700 leading-tight">{{ $member->prive_adres }}</span>
    <span class="block text-xs text-gray-500 leading-tight">{{ $member->prive_postcode }} {{ $member->prive_stad }}</span>
@else
    <span class="text-sm text-gray-400">—</span>
@endif
