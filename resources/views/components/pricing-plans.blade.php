@php
    // Formules réglées dans l'application (secours : lang/*/home.php).
    $plans = \App\Support\Formules::pour();
    $cols = match (count($plans)) {
        1 => 'lg:grid-cols-1 max-w-md',
        2 => 'lg:grid-cols-2 max-w-3xl',
        4 => 'lg:grid-cols-2 xl:grid-cols-4 max-w-7xl',
        default => 'lg:grid-cols-3 max-w-5xl',
    };
@endphp
@if ($plans !== [])
<div class="grid grid-cols-1 {{ $cols }} gap-10 mx-auto">
    @foreach ($plans as $plan)
    <article id="{{ $plan['code'] }}" class="price-card relative scroll-mt-24 flex flex-col items-center p-8 {{ $plan['highlighted'] ? 'selected' : '' }}">
        @if ($plan['badge'])
        <span class="absolute -top-3 rounded-full bg-[#FC912C] px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">{{ $plan['badge'] }}</span>
        @endif
        <h3 class="text-2xl font-bold gradient-text mb-2">{{ $plan['name'] }}</h3>
        <p class="mb-6 text-center">
            <span class="whitespace-nowrap text-3xl font-extrabold gradient-text lg:text-4xl">{{ $plan['price'] }}</span>
            <span class="ml-1 text-2xl text-gray-200">{{ $plan['currency'] }}</span>
            <span class="block mt-2 text-lg text-gray-300">{{ $plan['period'] }}</span>
        </p>
        <ul class="text-left text-gray-200 space-y-2 mb-6">
            @if ($plan['units'] !== '')
            <li><x-icon :name="$plan['icon']" class="text-orange-500 mr-2" /> {{ $plan['units'] }}</li>
            @endif
            @foreach ($plan['features'] as $feature)
            <li><x-icon :name="$feature['icon']" class="mr-2" /> {{ $feature['text'] }}</li>
            @endforeach
            @if ($plan['users'] !== '')
            <li><x-icon :name="$plan['users_icon']" class="mr-2" /> {{ $plan['users'] }}</li>
            @endif
        </ul>
        <a href="{{ $plan['url'] }}" rel="nofollow" data-plan="{{ $plan['code'] }}"
            class="btn-gradient px-6 py-2 font-bold rounded-full shadow mt-auto">{{ $plan['button'] }}</a>
    </article>
    @endforeach
</div>
@endif
<p class="mt-8 text-center text-gray-300">{{ __('home.pricing.trial', ['duree' => \App\Support\Formules::libelleEssai()]) }}</p>
