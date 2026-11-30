<div class="sticky top-[61px] z-20 -mx-4 bg-brand-light/95 dark:bg-brand-dark/95 backdrop-blur-xs border-b border-brand-orange/10 dark:border-brand-dark-border">
    <nav
        id="client-category-bar"
        class="flex items-center gap-2 overflow-x-auto scrollbar-none select-none snap-x scroll-px-4 px-4 py-2 pr-12"
        aria-label="Catégories du menu"
    >
        <button
            type="button"
            class="category-pill active shrink-0 snap-start px-3.5 py-1.5 rounded-full text-xs font-bold transition-all bg-brand-orange text-white shadow-2xs focus-ring"
            data-category-id="all"
        >
            Tout le menu
        </button>
        <!-- Les catégories dynamiques seront injectées ici par client.js -->
    </nav>
    <!-- Indication de défilement horizontal -->
    <div class="pointer-events-none absolute inset-y-0 right-0 w-12 bg-gradient-to-l from-brand-light dark:from-brand-dark to-transparent flex items-center justify-end pr-1.5 text-brand-orange" aria-hidden="true">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
    </div>
</div>
