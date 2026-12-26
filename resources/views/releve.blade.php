@php
    use App\Support\Blog;
    use App\Support\ReleveExemple;

    $locale = app()->getLocale();
    $fmt = fn (int $montant) => ReleveExemple::montant($montant, $locale);
    $date = fn (string $jour) => \Illuminate\Support\Carbon::parse($jour)->locale($locale)->isoFormat($locale === 'fr' ? 'DD/MM/YYYY' : 'D MMM YYYY');
    $colonnes = ['attendu', 'recu', 'ecart', 'impaye', 'net'];
    $totaux = $releve['totaux'];
    $parLocal = collect($releve['baux'])->groupBy('local');
    $fichiers = [
        ['ext' => 'pdf', 'icon' => 'file-invoice', 'label' => __('releve.downloads.pdf'), 'hint' => __('releve.downloads.pdf_hint')],
        ['ext' => 'csv', 'icon' => 'chart-line', 'label' => __('releve.downloads.csv'), 'hint' => __('releve.downloads.csv_hint')],
    ];
@endphp
<x-layout>
    <x-header />

    <main id="main-content" class="releve">
        <section class="releve-hero">
            <div class="blog-container">
                <p class="releve-badge"><x-icon name="lightbulb" class="mr-2" />{{ __('releve.badge') }}</p>
                <h1 class="releve-title gradient-text">{{ __('releve.title') }} {{ ReleveExemple::ANNEE }}</h1>
                <p class="releve-lead">{{ __('releve.lead') }}</p>
                <dl class="releve-facts">
                    <div><dt>{{ __('releve.facts.agency') }}</dt><dd>{{ $releve['agence'] }}</dd></div>
                    <div><dt>{{ __('releve.facts.as_at') }}</dt><dd>{{ $date($releve['arrete_le']) }}</dd></div>
                    <div><dt>{{ __('releve.facts.currency') }}</dt><dd>{{ $releve['devise'] }}</dd></div>
                </dl>
            </div>
        </section>

        <div class="blog-container">
            <section id="telecharger" class="releve-downloads" aria-labelledby="telecharger-title">
                <h2 id="telecharger-title" class="blog-section-title">{{ __('releve.downloads.title') }}</h2>
                <div class="releve-download-grid">
                    @foreach ($fichiers as $fichier)
                        <a href="{{ ReleveExemple::url($fichier['ext']) }}" class="releve-download" download data-releve-download="{{ $fichier['ext'] }}">
                            <span class="feature-icon releve-download-icon"><x-icon :name="$fichier['icon']" /></span>
                            <span>
                                <span class="releve-download-label">{{ $fichier['label'] }}</span>
                                <span class="releve-download-hint">{{ $fichier['hint'] }} · {{ strtoupper($fichier['ext']) }}, {{ ReleveExemple::taille($fichier['ext']) }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <p class="releve-note">{{ __('releve.downloads.note') }}</p>
            </section>

            <ul class="releve-summary" aria-label="{{ __('releve.monthly.total', ['annee' => ReleveExemple::ANNEE]) }}">
                @foreach (['attendu', 'recu', 'impaye', 'net'] as $cle)
                    <li class="releve-tile {{ $cle === 'impaye' ? 'releve-tile-alert' : '' }}">
                        <span class="releve-tile-label">{{ __('releve.summary.'.$cle) }}</span>
                        <span class="releve-tile-value">{{ $fmt($totaux[$cle]) }} <small>{{ $releve['devise'] }}</small></span>
                    </li>
                @endforeach
            </ul>

            <section id="mois" class="releve-section" aria-labelledby="mois-title">
                <h2 id="mois-title" class="blog-section-title">{{ __('releve.monthly.title') }}</h2>
                <p class="releve-scroll-hint">{{ __('releve.scroll') }}</p>
                <div class="blog-table releve-table" tabindex="0" role="region" aria-labelledby="mois-title">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('releve.monthly.month') }}</th>
                                @foreach ($colonnes as $cle)
                                    <th scope="col" class="releve-num">{{ __('releve.columns.'.$cle) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($releve['mois'] as $mois)
                                <tr>
                                    <th scope="row">{{ $mois['libelle'] }}</th>
                                    @foreach ($colonnes as $cle)
                                        <td class="releve-num {{ $cle === 'impaye' && $mois[$cle] > 0 ? 'releve-due' : '' }}">{{ $fmt($mois[$cle]) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row">{{ __('releve.monthly.total', ['annee' => ReleveExemple::ANNEE]) }}</th>
                                @foreach ($colonnes as $cle)
                                    <td class="releve-num">{{ $fmt($totaux[$cle]) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="locaux" class="releve-section" aria-labelledby="locaux-title">
                <h2 id="locaux-title" class="blog-section-title">{{ __('releve.leases.title') }}</h2>
                <p class="releve-scroll-hint">{{ __('releve.scroll') }}</p>
                <div class="blog-table releve-table" tabindex="0" role="region" aria-labelledby="locaux-title">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('releve.leases.unit') }}</th>
                                <th scope="col">{{ __('releve.leases.tenant') }}</th>
                                @foreach ($colonnes as $cle)
                                    <th scope="col" class="releve-num">{{ __('releve.columns.'.$cle) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($parLocal as $code => $baux)
                                @foreach ($baux as $bail)
                                    <tr>
                                        <th scope="row">{{ $code }}<span class="releve-sub">{{ $bail['libelle'] }}</span></th>
                                        <td>
                                            {{ $bail['locataire'] }}
                                            <span class="releve-sub">{{ $bail['bail'] }} ·
                                                {{ $bail['fin']
                                                    ? __('releve.leases.from_to', ['debut' => $date($bail['debut']), 'fin' => $date($bail['fin'])])
                                                    : __('releve.leases.since', ['date' => $date($bail['debut'])]) }}</span>
                                        </td>
                                        @foreach ($colonnes as $cle)
                                            <td class="releve-num {{ $cle === 'impaye' && $bail[$cle] > 0 ? 'releve-due' : '' }}">{{ $fmt($bail[$cle]) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                @if ($baux->count() > 1)
                                    <tr class="releve-subtotal">
                                        <th scope="row" colspan="2">{{ __('releve.leases.subtotal', ['local' => $code]) }}</th>
                                        @foreach ($colonnes as $cle)
                                            <td class="releve-num">{{ $fmt((int) $baux->sum($cle)) }}</td>
                                        @endforeach
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="2">{{ __('releve.monthly.total', ['annee' => ReleveExemple::ANNEE]) }}</th>
                                @foreach ($colonnes as $cle)
                                    <td class="releve-num">{{ $fmt($totaux[$cle]) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @if ($totaux['precompte'] > 0)
                    <p class="releve-note">{{ __('releve.precompte', ['montant' => $fmt($totaux['precompte']), 'devise' => $releve['devise']]) }}</p>
                @endif
            </section>

            <section id="lire" class="releve-section releve-reading" aria-labelledby="lire-title">
                <h2 id="lire-title" class="blog-section-title">{{ __('releve.definitions.title') }}</h2>
                <dl class="releve-definitions">
                    @foreach (__('releve.definitions.items') as $item)
                        <div>
                            <dt>{{ $item['term'] }}</dt>
                            <dd>{{ $item['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <aside class="blog-notice releve-limit" role="note">
                    <x-icon name="lightbulb" class="blog-notice-icon" />
                    <p>{{ __('releve.definitions.limit') }}</p>
                </aside>
                <h3 class="releve-app-title">{{ __('releve.app.title') }}</h3>
                <p class="releve-app-text">{{ __('releve.app.text') }}</p>
            </section>

            <section class="blog-cta releve-cta" aria-labelledby="releve-cta-title">
                <p class="blog-eyebrow">{{ __('blog.cta_eyebrow') }}</p>
                <h2 id="releve-cta-title">{{ __('releve.cta.title') }}</h2>
                <p>{{ __('releve.cta.text') }}</p>
                <div class="blog-cta-actions">
                    <a href="{{ locale_route('pricing') }}" class="btn-gradient blog-cta-button">{{ __('releve.cta.button') }} <x-icon name="arrow-right" class="ml-2" /></a>
                    <a href="{{ Blog::url('impots-loyers-proprietaire-cameroun') }}" class="blog-cta-secondary">{{ __('releve.cta.article') }}</a>
                </div>
            </section>
        </div>
    </main>

    <x-footer />
</x-layout>
