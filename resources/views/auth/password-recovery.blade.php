<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.theme')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $resetToken ? 'Nouveau mot de passe' : 'Mot de passe oublié' }} · Qreatery</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/password-recovery.js'])
</head>
<body class="min-h-screen bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white font-sans flex items-center justify-center p-5">
    <main class="w-full max-w-md bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg p-6 shadow-sm space-y-5">
        <a href="{{ route('login') }}" class="text-lg font-black text-brand-orange">Qreatery</a>
        <h1 class="text-xl font-bold">{{ $resetToken ? 'Choisir un nouveau mot de passe' : 'Mot de passe oublié ?' }}</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $resetToken ? 'Saisissez votre nouveau mot de passe et confirmez-le.' : 'Indiquez votre adresse e-mail pour recevoir un lien de réinitialisation.' }}</p>
        <form id="password-recovery-form" action="{{ route($resetToken ? 'api.v1.auth.password.update' : 'api.v1.auth.password.email') }}" method="POST" data-reset="{{ $resetToken ? 'true' : 'false' }}" class="space-y-4">
            @csrf
            @if($resetToken)
                <input type="hidden" name="token" value="{{ $resetToken }}">
            @endif
            <div class="space-y-1">
                <label for="recovery-email" class="text-sm font-semibold">Adresse e-mail</label>
                <input id="recovery-email" type="email" name="email" required autocomplete="email" value="{{ $email }}" class="w-full p-3 rounded-brand border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-brand-dark">
            </div>
            @if($resetToken)
                @foreach(['password' => 'Nouveau mot de passe', 'password_confirmation' => 'Confirmer le mot de passe'] as $field => $label)
                    <div class="space-y-1">
                        <label for="recovery-{{ $field }}" class="text-sm font-semibold">{{ $label }}</label>
                        <div class="relative">
                            <input id="recovery-{{ $field }}" type="password" name="{{ $field }}" data-password-field required minlength="8" autocomplete="new-password" class="w-full p-3 pr-12 rounded-brand border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-brand-dark">
                            <x-password-toggle :target="'recovery-'.$field" />
                        </div>
                    </div>
                @endforeach
                <p class="text-xs text-gray-500">8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</p>
            @endif
            <p id="password-recovery-message" role="status" aria-live="polite" class="text-sm text-center"></p>
            <button type="submit" class="w-full p-3 rounded-brand bg-brand-orange hover:bg-brand-orange-dark text-white font-bold disabled:opacity-60">{{ $resetToken ? 'Enregistrer mon mot de passe' : 'Recevoir le lien' }}</button>
        </form>
        <a id="password-recovery-login" href="{{ route('login') }}" class="inline-block text-sm font-semibold text-brand-orange hover:underline">Retour à la connexion</a>
    </main>
</body>
</html>
