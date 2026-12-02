<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    @include('partials.theme')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F97316">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Qreatery</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-[#0B0F19] text-gray-100 font-sans antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-md text-center space-y-6">
        <a href="/" class="inline-flex items-center gap-3" aria-label="Retour à l'accueil Qreatery">
            <span class="w-11 h-11 rounded-brand bg-brand-orange text-white flex items-center justify-center font-black text-xl shadow-md">Q</span>
            <span class="font-extrabold text-xl tracking-tight text-white">QREATERY</span>
        </a>

        <div class="bg-[#111827] border border-gray-800 rounded-brand-xl p-8 space-y-4 shadow-2xl">
            <p class="text-5xl font-black text-brand-orange font-mono">@yield('code')</p>
            <h1 class="text-xl font-bold text-white">@yield('heading')</h1>
            <p class="text-sm text-gray-400 leading-relaxed">@yield('message')</p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <a href="/" class="w-full sm:w-auto px-5 py-3 rounded-brand bg-brand-orange hover:bg-brand-orange-dark text-white text-sm font-bold transition-colors">
                    Retour à l'accueil
                </a>
                <a href="javascript:history.back()" class="w-full sm:w-auto px-5 py-3 rounded-brand bg-gray-800 hover:bg-gray-700 text-gray-200 text-sm font-semibold transition-colors">
                    Page précédente
                </a>
            </div>
        </div>

        <p class="text-xs text-gray-500">
            Besoin d'aide ? <a href="mailto:{{ config('qreatery.contact.email') }}" class="text-brand-orange hover:underline">{{ config('qreatery.contact.email') }}</a>
        </p>
    </main>
</body>
</html>
