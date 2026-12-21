<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <h2 class="font-semibold text-gray-800 mb-4">Artikel</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Naam <span class="text-red-500">*</span></label>
            <input type="text" name="naam" value="{{ old('naam', $artikel->naam ?? '') }}" required
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                   placeholder="bijv. Jas met logo">
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Omschrijving</label>
            <textarea name="omschrijving" rows="2"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                      placeholder="bijv. merk, kleur of leverancier">{{ old('omschrijving', $artikel->omschrijving ?? '') }}</textarea>
        </div>
        <div class="md:col-span-2">
            <input type="hidden" name="actief" value="0">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="actief" value="1" class="rounded border-gray-300"
                       @checked(old('actief', isset($artikel) ? $artikel->actief : true))>
                Actief (uit = verborgen in het overzicht, voorraad blijft bewaard)
            </label>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <h2 class="font-semibold text-gray-800 mb-1">Voorraad per maat</h2>
    <p class="text-xs text-gray-400 mb-4">Leeg laten telt als 0.</p>
    <div class="grid grid-cols-4 md:grid-cols-8 gap-3">
        @foreach ($maten as $maat)
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 text-center">{{ $maat }}</label>
            <input type="number" name="voorraad[{{ $maat }}]" min="0" step="1"
                   value="{{ old("voorraad.$maat", isset($artikel) ? ($artikel->aantal($maat) ?: '') : '') }}"
                   placeholder="0"
                   class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm text-center tabular-nums focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        </div>
        @endforeach
    </div>
</div>
