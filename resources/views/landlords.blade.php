@php
    $badge = [
        'partial' => 'bg-[#FC912C]/15 text-[#FC912C] ring-[#FC912C]/40',
        'paid' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-400/40',
        'free' => 'bg-[#7D30FA]/20 text-[#c9a7ff] ring-[#7D30FA]/50',
    ];
@endphp
<x-layout>
    <x-header />

    <main id="main-content">
    <article>
    <nav aria-label="{{ __('site.breadcrumb') }}" class="px-4 md:px-8 lg:px-24 pt-6 text-sm text-white/60">
        <ol class="flex flex-wrap gap-2">
            <li><a href="{{ locale_route('index') }}" class="hover:text-white">{{ __('site.nav.home') }}</a> <span aria-hidden="true">/</span></li>
            <li aria-current="page" class="text-white/80">{{ __('seo.landlords.nav') }}</li>
        </ol>
    </nav>

    <section id="intro" class="py-12 md:py-16 px-4 md:px-8 lg:px-24">
        <div class="max-w-4xl">
            <p class="text-sm md:text-base font-semibold uppercase tracking-wide text-[#FC912C] mb-4">{{ __('landlords.hero.eyebrow') }}</p>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold mb-6">{{ __('landlords.hero.title') }}</h1>
            <p class="text-lg md:text-xl text-gray-300 mb-4">{{ __('landlords.hero.lead') }}</p>
            <p class="text-base md:text-lg text-white/70 mb-8">{{ __('landlords.hero.audience') }}</p>
            <div class="flex flex-col sm:flex-row gap-4">
                <a href="{{ __('site.demo_url') }}" target="_blank" rel="noopener noreferrer"
                    class="btn-gradient px-8 py-3 rounded-full font-bold text-lg shadow-lg text-center">{{ __('landlords.hero.cta_demo') }}</a>
                <a href="{{ locale_route('pricing') }}"
                    class="border-2 border-white/80 rounded-full px-8 py-3 font-semibold text-lg text-center hover:bg-white hover:text-[#7D30FA] transition duration-300">{{ __('landlords.hero.cta_pricing') }}</a>
            </div>
        </div>
    </section>

    <section id="point-du-5" aria-labelledby="point-du-5-title" class="py-14 px-4 md:px-8 lg:px-24 bg-gradient-to-br from-[#21153D] via-[#140925] to-black">
        <div class="max-w-4xl mx-auto">
            <h2 id="point-du-5-title" class="text-3xl md:text-4xl font-bold mb-8 gradient-text">{{ __('landlords.example.title') }}</h2>
            <div class="overflow-x-auto rounded-xl ring-1 ring-white/10 bg-black/40">
                <table class="w-full text-left">
                    <caption class="caption-bottom px-4 py-3 text-sm text-white/60 text-left">{{ __('landlords.example.caption') }}</caption>
                    <thead class="bg-white/5 text-sm uppercase tracking-wide text-white/70">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('landlords.example.col_space') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('landlords.example.col_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @foreach (__('landlords.example.rows') as $row)
                        <tr>
                            <th scope="row" class="px-4 py-4 font-semibold whitespace-nowrap align-top">{{ $row['space'] }}</th>
                            <td class="px-4 py-4">
                                <span class="inline-block mb-1 mr-2 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $badge[$row['state']] }}">{{ __('landlords.example.states.'.$row['state']) }}</span>
                                <span class="text-gray-200">{{ $row['status'] }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-8 text-lg md:text-xl text-gray-200">{{ __('landlords.example.summary') }}</p>
        </div>
    </section>

    <section id="bail-loyer" aria-labelledby="bail-loyer-title" class="py-14 px-4 md:px-8 lg:px-24">
        <h2 id="bail-loyer-title" class="text-3xl md:text-4xl font-bold text-center mb-10 gradient-text">{{ __('landlords.steps.title') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 max-w-6xl mx-auto">
            @foreach (__('landlords.steps.items') as $item)
            <div class="flex flex-col items-center text-center space-y-3">
                <span class="feature-icon"><x-icon :name="$item['icon']" /></span>
                <h3 class="font-semibold text-xl">{{ $item['title'] }}</h3>
                <p class="text-gray-300">{{ $item['text'] }}</p>
            </div>
            @endforeach
        </div>
    </section>

    <section id="temoignage" aria-labelledby="temoignage-title" class="py-14 px-4 bg-[#130822]">
        <div class="max-w-3xl mx-auto text-center">
            <h2 id="temoignage-title" class="text-3xl md:text-4xl font-bold mb-6 gradient-text">{{ __('landlords.proof.title') }}</h2>
            <p class="text-lg text-gray-200 mb-6">{{ __('landlords.proof.text') }}</p>
            <a href="{{ locale_route('index') }}#temoignages" class="font-semibold text-[#FC912C] underline underline-offset-4 hover:text-white">{{ __('landlords.proof.link') }}</a>
        </div>
    </section>

    <section id="questions" aria-labelledby="questions-title" class="py-14 px-4 md:px-8 lg:px-24">
        <div class="max-w-3xl mx-auto">
            <h2 id="questions-title" class="text-3xl md:text-4xl font-bold mb-8 gradient-text">{{ __('landlords.faq.title') }}</h2>
            <div class="space-y-4">
                @foreach (\App\Support\Seo::landlordsFaq() as $item)
                <details class="group rounded-xl bg-white/5 ring-1 ring-white/10 p-5" @if($loop->first) open @endif>
                    <summary class="cursor-pointer list-none font-semibold text-lg flex justify-between gap-4">
                        <h3 class="inline">{{ $item['q'] }}</h3>
                        <span aria-hidden="true" class="text-[#FC912C] transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-3 text-gray-300">{{ $item['a'] }}
                        @if (($item['link'] ?? null) === 'pricing')
                        <a href="{{ locale_route('pricing') }}" class="font-semibold text-[#FC912C] underline underline-offset-4 hover:text-white">{{ __('landlords.faq.pricing_link') }}</a>
                        @endif
                    </p>
                </details>
                @endforeach
            </div>
        </div>
    </section>

    <section id="demo" aria-labelledby="demo-title" class="py-16 px-4">
        <div class="max-w-4xl mx-auto bg-focus-blue rounded-xl shadow-lg p-8 text-white text-center">
            <h2 id="demo-title" class="text-3xl font-bold mb-4">{{ __('landlords.cta.title') }}</h2>
            <p class="text-xl mb-8">{{ __('landlords.cta.question') }}</p>
            <a href="{{ __('site.demo_url') }}" target="_blank" rel="noopener noreferrer"
                class="inline-block bg-white text-[#7D30FA] font-bold rounded-full px-8 py-3 hover:bg-transparent hover:text-white transition duration-300 hover:ring-2 hover:ring-white">{{ __('landlords.cta.button') }}</a>
        </div>
    </section>
    </article>
    </main>

    <x-footer />
</x-layout>
