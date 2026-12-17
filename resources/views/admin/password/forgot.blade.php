<x-admin.guest-layout title="Mot de passe oublié" intro="Saisissez l’e-mail du compte : vous recevrez un lien pour choisir un nouveau mot de passe.">
    <form method="POST" action="{{ route('password.email') }}" class="grid gap-4 rounded-xl bg-[#1D142B] p-5 sm:p-8">
        @csrf
        <label class="grid gap-1 text-sm">
            E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" class="min-h-12 rounded border border-gray-800 bg-black px-3 py-3 text-base text-white">
        </label>
        @if ($errors->any())
            <ul class="text-sm text-red-500">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <button type="submit" class="btn-gradient min-h-12 rounded-full py-3 text-base font-bold">Envoyer le lien</button>
    </form>
</x-admin.guest-layout>
