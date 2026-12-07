@auth
    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
        @csrf
        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-11 px-3 py-2 rounded-brand border border-red-200 dark:border-red-900 bg-white dark:bg-brand-dark-card text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold" title="Se déconnecter de cet appareil">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V5a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            <span>Déconnexion</span>
        </button>
    </form>
@endauth
