<x-admin.layout title="Recherches">
    @php
        $periods = ['today' => 'Aujourd’hui', '7' => '7 jours', '30' => '30 jours', '90' => '90 jours', 'all' => 'Tout'];
        $filters = fn (array $params) => route('admin.searches', array_filter(array_merge(['period' => $period, 'locale' => $locale, 'source' => $source], $params)));
        $groups = __('search.groups', [], 'fr');
        $tryUrl = fn ($row) => \App\Support\Locales::route('search', [], $row->locale ?: \App\Support\Locales::default()).'?'.http_build_query(['q' => $row->label]);
        $cards = [
            'total' => ['Recherches', number_format($stats['total'], 0, ',', ' ')],
            'unique' => ['Visiteurs (sessions distinctes)', number_format($stats['unique'], 0, ',', ' ')],
            'zero_rate' => ['Sans résultat', $stats['zero_rate'].' %'],
            'click_rate' => ['Résultat choisi', $stats['click_rate'].' %'],
        ];
    @endphp

    <h1 class="mb-2 text-3xl font-bold text-white">Recherches</h1>
    <p class="mb-6 text-sm text-gray-400">Ce que les visiteurs cherchent sur le site, ce qu’ils ne trouvent pas et ce qu’ils choisissent. Une ligne par recherche aboutie (pas par frappe), robots exclus, sans adresse IP ; conservé 13 mois.</p>

    <div class="mb-8 grid gap-3">
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            @foreach ($periods as $key => $label)
                <a href="{{ $filters(['period' => $key]) }}" class="rounded-full px-4 py-3 text-center text-sm font-semibold {{ $period === $key ? 'btn-gradient' : 'border border-gray-800 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <span class="self-center text-gray-400">Langue :</span>
            @foreach (['' => 'Toutes'] + array_combine(\App\Support\Locales::codes(), array_map('strtoupper', \App\Support\Locales::codes())) as $key => $label)
                <a href="{{ $filters(['locale' => $key ?: null]) }}" class="rounded-full px-3 py-1 font-semibold {{ (string) $locale === (string) $key ? 'bg-[#7D30FA] text-white' : 'border border-gray-800 hover:text-white' }}">{{ $label }}</a>
            @endforeach
            <span class="ml-2 self-center text-gray-400">Origine :</span>
            @foreach (['' => 'Toutes', 'palette' => 'Palette', 'page' => 'Page de résultats'] as $key => $label)
                <a href="{{ $filters(['source' => $key ?: null]) }}" class="rounded-full px-3 py-1 font-semibold {{ (string) $source === (string) $key ? 'bg-[#7D30FA] text-white' : 'border border-gray-800 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($cards as $key => [$label, $value])
            <section class="rounded-xl bg-[#1D142B] p-6" data-stat="{{ $key }}">
                <p class="text-sm text-gray-400">{{ $label }}</p>
                <p class="text-3xl font-bold text-white md:text-4xl">{{ $value }}</p>
            </section>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ([['top', 'Requêtes les plus fréquentes', 'Aucune recherche sur cette période.'], ['missing', 'Requêtes sans résultat (contenus à écrire)', 'Aucune recherche sans résultat : tout ce qui est cherché est trouvé.']] as [$key, $heading, $empty])
            <section class="overflow-x-auto rounded-xl bg-[#1D142B]" data-report="{{ $key }}">
                <h2 class="px-4 pt-4 text-lg font-semibold text-white">{{ $heading }}</h2>
                <table class="mt-2 w-full min-w-[28rem] text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-800 text-gray-400">
                            <th class="px-4 py-3 font-semibold" scope="col">Requête</th>
                            <th class="px-4 py-3 font-semibold" scope="col">Fois</th>
                            @if ($key === 'top')
                                <th class="px-4 py-3 font-semibold" scope="col">Résultats</th>
                                <th class="px-4 py-3 font-semibold" scope="col">Choix</th>
                            @endif
                            <th class="px-4 py-3 font-semibold" scope="col"><span class="sr-only">Tester</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($$key as $row)
                            <tr class="border-b border-gray-800">
                                <th class="px-4 py-3 font-semibold text-white" scope="row" style="overflow-wrap: anywhere">{{ $row->label }}</th>
                                <td class="px-4 py-3">{{ $row->total }}</td>
                                @if ($key === 'top')
                                    <td class="px-4 py-3">{{ (int) $row->results }}</td>
                                    <td class="px-4 py-3">{{ $row->clicks }}</td>
                                @endif
                                <td class="px-4 py-3 text-right"><a href="{{ $tryUrl($row) }}" target="_blank" rel="noopener noreferrer" class="whitespace-nowrap text-[#FC912C] hover:text-white">Tester sur le site</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-4 py-6 text-gray-400" colspan="5">{{ $empty }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>

    <section class="mt-6 overflow-x-auto rounded-xl bg-[#130822]" data-report="clicked">
        <h2 class="px-4 pt-4 text-lg font-semibold text-white">Résultats les plus choisis</h2>
        <table class="mt-2 w-full min-w-[32rem] text-left text-sm">
            <thead>
                <tr class="border-b border-gray-800 text-gray-400">
                    <th class="px-4 py-3 font-semibold" scope="col">Résultat</th>
                    <th class="px-4 py-3 font-semibold" scope="col">Type</th>
                    <th class="px-4 py-3 font-semibold" scope="col">Choisi</th>
                    <th class="px-4 py-3 font-semibold" scope="col">Position moyenne</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clicked as $row)
                    <tr class="border-b border-gray-800">
                        <th class="px-4 py-3 font-semibold text-white" scope="row">
                            @if ($row->url)
                                <a href="{{ $row->url }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#FC912C]">{{ $row->title }}</a>
                            @else
                                {{ $row->title }}
                            @endif
                        </th>
                        <td class="px-4 py-3">{{ $groups[$row->clicked_type] ?? $row->clicked_type }}</td>
                        <td class="px-4 py-3">{{ $row->total }}</td>
                        <td class="px-4 py-3">{{ $row->position !== null ? number_format((float) $row->position, 1, ',', ' ') : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-gray-400" colspan="4">Aucun résultat choisi sur cette période.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin.layout>
