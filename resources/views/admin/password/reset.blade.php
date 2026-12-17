<x-admin.guest-layout title="Nouveau mot de passe" intro="Choisissez un mot de passe d’au moins 8 caractères.">
    <form method="POST" action="{{ route('password.update') }}" class="grid gap-4 rounded-xl bg-[#1D142B] p-5 sm:p-8">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="grid gap-1 text-sm">
            E-mail
            <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" class="min-h-12 rounded border border-gray-800 bg-black px-3 py-3 text-base text-white">
        </label>
        <label class="grid gap-1 text-sm">
            Nouveau mot de passe
            <x-admin.password-input name="password" required minlength="8" autofocus autocomplete="new-password" />
        </label>
        <label class="grid gap-1 text-sm">
            Confirmer le mot de passe
            <x-admin.password-input name="password_confirmation" required minlength="8" autocomplete="new-password" />
        </label>
        @if ($errors->any())
            <ul class="text-sm text-red-500">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            @if ($errors->has('email'))
                <a href="{{ route('password.request') }}" class="text-sm text-[#FC912C] underline">Demander un nouveau lien</a>
            @endif
        @endif
        <button type="submit" class="btn-gradient min-h-12 rounded-full py-3 text-base font-bold">Enregistrer le mot de passe</button>
    </form>
</x-admin.guest-layout>
