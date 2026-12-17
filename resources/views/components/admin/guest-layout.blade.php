@props(['title', 'intro' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }} — Focus Rent</title>
    @include('admin.partials.pwa')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0A0413] text-gray-200" style="padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom)">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
        <h1 class="mb-2 text-center text-3xl font-bold gradient-text">{{ $title }}</h1>
        @if ($intro)
            <p class="mb-6 text-center text-sm text-gray-400">{{ $intro }}</p>
        @endif
        @if (session('status'))
            <p class="mb-4 rounded-lg border border-green-500/40 bg-green-500/10 px-4 py-3 text-sm text-green-400" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="mb-4 rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-500" role="alert">{{ session('error') }}</p>
        @endif
        {{ $slot }}
        <a href="{{ route('login') }}" class="mt-6 text-center text-sm text-gray-400 underline hover:text-white">Retour à la connexion</a>
    </main>
</body>
</html>
