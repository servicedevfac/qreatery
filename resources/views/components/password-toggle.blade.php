@props(['target'])

<button type="button" data-password-toggle aria-controls="{{ $target }}" aria-pressed="false" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" class="absolute inset-y-0 right-0 flex items-center justify-center w-11 text-gray-500 dark:text-gray-400 hover:text-brand-orange rounded-r-brand focus-visible:outline-2 focus-visible:outline-brand-orange">
    <svg data-eye-show class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7-9.75-7-9.75-7z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
    <svg data-eye-hide class="hidden w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.6 5.1A11.2 11.2 0 0112 5c6.25 0 9.75 7 9.75 7a18.7 18.7 0 01-3.4 4.4M6.2 6.2A20.4 20.4 0 002.25 12s3.5 7 9.75 7a10.2 10.2 0 005.1-1.4M9.9 9.9a3 3 0 004.2 4.2"/></svg>
</button>
