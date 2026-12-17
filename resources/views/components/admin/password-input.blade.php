{{-- Champ mot de passe avec un bouton œil pour afficher ou masquer la saisie. --}}
<span class="relative block" data-password-field>
    <input type="password" {{ $attributes->merge(['class' => 'min-h-12 w-full rounded border border-gray-800 bg-black py-3 pl-3 pr-12 text-base text-white']) }}>
    <button type="button" data-password-toggle aria-label="Afficher le mot de passe" aria-pressed="false" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-gray-400 hover:text-white focus-visible:text-white">
        <svg data-eye-open xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg data-eye-closed hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M10.7 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.2 3.2M6.6 6.6A17.4 17.4 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/></svg>
    </button>
</span>
