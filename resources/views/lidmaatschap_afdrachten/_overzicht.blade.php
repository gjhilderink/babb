{{--
    Overzicht per seizoen (1 sep t/m 31 aug, aangeduid met het startjaar) van
    afdrachten op basis van het lidmaatschapspakket.
    Verwacht: $soort, $overzicht.
--}}
@use('App\Support\Seizoen')
@php
    $euro           = fn ($b) => '€ '.number_format($b, 2, ',', '.');
    $metReservering = $soort === 'bonboys';
    $magBewerken    = \App\Services\AclService::allowed(($soort === 'sponsorcommissie' ? 'sponsorcommissie' : 'financieel').'.manage');
    $magLedenZien   = \App\Services\AclService::allowed('members.view');
    // Vrijgeven per seizoen (alleen sponsorcommissie, alleen voor beheerders)
    $metVrijgave    = $soort === 'sponsorcommissie' && $magBewerken;
    $kolommen       = ($metReservering ? 9 : 6) + ($metVrijgave ? 1 : 0);
@endphp

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-8">
    <div class="px-5 py-3 border-b border-gray-100">
        <h2 class="font-semibold text-gray-800">Afdracht lidmaatschappen per seizoen</h2>
        <p class="text-xs text-gray-500 mt-0.5">
            Op basis van de actieve leden en de afdracht per pakket. Een seizoen loopt van 1 september t/m 31 augustus.
            @if ($metReservering)
                De <a href="{{ route('reserveringen.index') }}" class="text-bb-green-600 hover:underline">reservering</a> van het seizoen gaat eraf.
            @endif
        </p>
    </div>
    <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Jaar / seizoen</th>
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Leden</th>
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Totaal</th>
                @if ($metReservering)
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Reservering</th>
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Af te dragen</th>
                @endif
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Overgemaakt</th>
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Nog over te maken</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Jaar overgemaakt</th>
                @if ($metVrijgave)
                <th class="px-5 py-3 text-left font-semibold text-gray-600" title="Vrijgegeven seizoenen zijn zichtbaar voor wie de afdracht alleen mag inzien of downloaden">Vrijgegeven</th>
                @endif
                @if ($metReservering)
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Bestemming</th>
                @endif
            </tr>
        </thead>
        @foreach ($overzicht as $rij)
        <tbody class="divide-y divide-gray-100 border-t border-gray-100" x-data="{ open: false }">
            <tr class="hover:bg-gray-50">
                <td class="px-5 py-3 whitespace-nowrap">
                    <span class="font-medium text-gray-900">{{ $rij['jaar'] }}</span> <span class="text-xs text-gray-500">seizoen {{ Seizoen::label($rij['jaar']) }}</span>
                    <a href="{{ route('lidmaatschap-afdrachten.leden-pdf', [$soort, $rij['jaar']]) }}"
                       title="Ledenlijst seizoen {{ Seizoen::label($rij['jaar']) }} downloaden (PDF)"
                       class="ml-2 inline-flex items-center gap-1 text-xs text-bb-green-600 hover:underline font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        Leden (PDF)
                    </a>
                </td>
                <td class="px-5 py-3 text-right text-gray-600">{{ $rij['aantal'] }}</td>
                <td class="px-5 py-3 text-right whitespace-nowrap">{{ $euro($rij['totaal']) }}</td>
                @if ($metReservering)
                <td class="px-5 py-3 text-right whitespace-nowrap text-gray-600">{{ $rij['reservering'] > 0 ? '− '.$euro($rij['reservering']) : '—' }}</td>
                <td class="px-5 py-3 text-right whitespace-nowrap font-semibold">{{ $euro($rij['af_te_dragen']) }}</td>
                @endif
                <td class="px-5 py-3 text-right whitespace-nowrap text-green-600">
                    {{ $euro($rij['overgemaakt']) }}
                    @if ($rij['gemarkeerd']->isNotEmpty())
                        <button type="button" @click="open = !open" class="block ml-auto text-xs text-bb-green-600 hover:underline font-medium">
                            <span x-text="open ? 'Verberg leden' : 'Toon {{ $rij['gemarkeerd']->count() }} {{ $rij['gemarkeerd']->count() === 1 ? 'lid' : 'leden' }}'"></span>
                        </button>
                    @endif
                </td>
                <td class="px-5 py-3 text-right whitespace-nowrap text-orange-500">{{ $euro($rij['open']) }}</td>
                <td class="px-5 py-3">
                    @if ($rij['aantal'] === 0)
                        <span class="text-xs text-gray-400">—</span>
                    @elseif ($rij['open_aantal'] === 0)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                Ja, op {{ $rij['overgemaakt_op']->format('d-m-Y') }}
                            </span>
                            @if ($magBewerken)
                            <form method="POST" action="{{ route('lidmaatschap-afdrachten.jaar-ongedaan', $soort) }}"
                                  onsubmit="return confirm('Markering overgemaakt voor seizoen {{ Seizoen::label($rij['jaar']) }} verwijderen?')">
                                @csrf @method('DELETE')
                                <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-600">Ongedaan maken</button>
                            </form>
                            @endif
                        </div>
                    @elseif (!$magBewerken)
                        @if ($rij['overgemaakt'] > 0)
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">Deels</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-700">Nee</span>
                        @endif
                    @else
                        <form method="POST" action="{{ route('lidmaatschap-afdrachten.markeer-alles', $soort) }}" class="flex flex-wrap items-center gap-2"
                              onsubmit="return confirm('Seizoen {{ Seizoen::label($rij['jaar']) }} markeren als overgemaakt?')">
                            @csrf
                            <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                            @if ($rij['overgemaakt'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">Deels</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-700">Nee</span>
                            @endif
                            <input type="date" name="overgemaakt_op" value="{{ now()->format('Y-m-d') }}" required
                                   class="border border-gray-300 rounded-lg px-2 py-0.5 text-xs">
                            <button type="submit" class="text-xs text-bb-green-600 hover:underline font-medium">Markeer jaar overgemaakt</button>
                        </form>
                    @endif
                </td>
                @if ($metVrijgave)
                <td class="px-5 py-3 whitespace-nowrap">
                    @if ($rij['vrijgegeven_op'])
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                Ja, op {{ $rij['vrijgegeven_op']->format('d-m-Y') }}
                            </span>
                            <form method="POST" action="{{ route('lidmaatschap-afdrachten.vrijgave-intrekken', $soort) }}"
                                  onsubmit="return confirm('Vrijgave van seizoen {{ Seizoen::label($rij['jaar']) }} intrekken?')">
                                @csrf @method('DELETE')
                                <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-600">Intrekken</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('lidmaatschap-afdrachten.vrijgeven', $soort) }}"
                              onsubmit="return confirm('Seizoen {{ Seizoen::label($rij['jaar']) }} vrijgeven?')">
                            @csrf
                            <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                            <button type="submit" class="text-xs text-bb-green-600 hover:underline font-medium">Vrijgeven</button>
                        </form>
                    @endif
                </td>
                @endif
                @if ($metReservering)
                <td class="px-5 py-3 min-w-[16rem]">
                    @if (!$magBewerken)
                    <span class="text-sm text-gray-700 whitespace-pre-line">{{ $rij['bestemming'] ?: '—' }}</span>
                    @else
                    <form method="POST" action="{{ route('lidmaatschap-afdrachten.bestemming', $soort) }}" class="flex items-start gap-2"
                          x-data="{ origineel: @js($rij['bestemming'] ?? ''), tekst: @js($rij['bestemming'] ?? '') }">
                        @csrf @method('PUT')
                        <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                        <textarea name="bestemming" rows="1" maxlength="2000" x-model="tekst" placeholder="Bestemming toevoegen…"
                                  class="flex-1 border border-transparent hover:border-gray-300 focus:border-gray-300 rounded-lg px-2 py-1 text-sm resize-y focus:outline-none focus:ring-2 focus:ring-bb-green-600"></textarea>
                        <button type="submit" x-show="tekst !== origineel" x-cloak
                                class="text-xs text-bb-green-600 hover:underline font-medium whitespace-nowrap pt-1.5">Opslaan</button>
                    </form>
                    @endif
                </td>
                @endif
            </tr>
            @if ($rij['gemarkeerd']->isNotEmpty())
            <tr x-show="open" x-cloak class="bg-gray-50">
                <td colspan="{{ $kolommen }}" class="px-5 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="text-xs font-semibold text-gray-600">Als overgemaakt gemarkeerd – seizoen {{ Seizoen::label($rij['jaar']) }}</div>
                        @if ($magBewerken)
                        <form method="POST" action="{{ route('lidmaatschap-afdrachten.jaar-ongedaan', $soort) }}"
                              onsubmit="return confirm('Alle {{ $rij['gemarkeerd']->count() }} markering(en) overgemaakt voor seizoen {{ Seizoen::label($rij['jaar']) }} wissen? De bedragen worden daarna weer berekend op basis van het pakket.')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="jaar" value="{{ $rij['jaar'] }}">
                            <button type="submit" class="text-xs text-red-600 hover:underline font-medium">Markeringen wissen</button>
                        </form>
                        @endif
                    </div>
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="text-gray-500">
                                <th class="py-1 pr-4 text-left font-medium">Lid</th>
                                <th class="py-1 pr-4 text-left font-medium">Bedrijf</th>
                                <th class="py-1 pr-4 text-left font-medium">Pakket</th>
                                <th class="py-1 pr-4 text-right font-medium">Bedrag</th>
                                <th class="py-1 text-left font-medium">Overgemaakt op</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($rij['gemarkeerd'] as $regel)
                            <tr>
                                <td class="py-1 pr-4">@if ($magLedenZien)<a href="{{ route('members.show', $regel['member']) }}" class="text-gray-900 hover:underline">{{ $regel['member']->last_name }}, {{ $regel['member']->first_name }}</a>@else{{ $regel['member']->last_name }}, {{ $regel['member']->first_name }}@endif</td>
                                <td class="py-1 pr-4 text-gray-600">{{ $regel['member']->company_name }}</td>
                                <td class="py-1 pr-4 text-gray-600">{{ $regel['pakket'] ?? '—' }}</td>
                                <td class="py-1 pr-4 text-right whitespace-nowrap">{{ $euro($regel['bedrag']) }}</td>
                                <td class="py-1 whitespace-nowrap">{{ $regel['overgemaakt_op']->format('d-m-Y') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="font-semibold">
                            <tr class="border-t border-gray-300">
                                <td colspan="3" class="py-1 pr-4">Totaal gemarkeerd</td>
                                <td class="py-1 pr-4 text-right whitespace-nowrap">{{ $euro($rij['overgemaakt_bruto']) }}</td>
                                <td></td>
                            </tr>
                            @if ($metReservering && $rij['reservering'] > 0)
                            <tr class="font-normal text-gray-600">
                                <td colspan="3" class="py-1 pr-4">Min reservering → overgemaakt</td>
                                <td class="py-1 pr-4 text-right whitespace-nowrap">{{ $euro($rij['overgemaakt']) }}</td>
                                <td></td>
                            </tr>
                            @endif
                        </tfoot>
                    </table>
                </td>
            </tr>
            @endif
        </tbody>
        @endforeach
        @if ($overzicht->isEmpty())
        <tbody><tr><td colspan="{{ $kolommen }}" class="px-5 py-6 text-center text-gray-400">
            {{ $soort === 'sponsorcommissie' && !$magBewerken ? 'Er zijn nog geen seizoenen vrijgegeven.' : 'Nog geen seizoenen.' }}
        </td></tr></tbody>
        @endif
    </table>
    </div>
</div>
