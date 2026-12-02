<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.theme')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F97316">

    <title>Aucun établissement · Qreatery</title>

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-gray-100 font-sans antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-md bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-8 text-center space-y-5">
        <a href="/" class="inline-flex items-center gap-2.5 font-black text-lg tracking-tight text-brand-text dark:text-white">
            <span class="w-10 h-10 rounded-brand bg-brand-orange text-white flex items-center justify-center text-lg shadow-sm">Q</span>
            <span>QREATERY</span>
        </a>

        <div class="space-y-2">
            <h1 class="text-xl font-bold text-brand-text dark:text-white">Aucun établissement</h1>
            <p class="text-base text-gray-600 dark:text-gray-300 leading-relaxed">
                Votre compte n'est rattaché à aucun établissement. Contactez l'administrateur.
            </p>
            @auth
                <p class="text-sm text-gray-500 dark:text-gray-400">Connecté en tant que {{ auth()->user()->email }}</p>
            @endauth
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-11 px-4 py-2.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-base font-bold rounded-brand transition-colors shadow-sm">
                Se déconnecter
            </button>
        </form>
    </main>
</body>
</html>
