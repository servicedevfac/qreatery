<!-- Modale Connexion Propriétaire / Personnel Restaurant -->
<div id="modal-owner-auth" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <!-- En-tête -->
        <div class="p-5 border-b border-gray-200 dark:border-brand-dark-border flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-brand bg-brand-orange text-white flex items-center justify-center font-black text-sm">
                    Q
                </span>
                <div>
                    <h3 class="text-sm font-bold text-brand-text dark:text-white">Espace Propriétaire &amp; Gestion</h3>
                </div>
            </div>
            <button type="button" id="btn-close-owner-auth" class="text-gray-400 hover:text-gray-600 dark:hover:text-white p-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <!-- Alerte Erreur -->
            <div id="owner-auth-error" class="hidden p-3 rounded-brand bg-rose-50 dark:bg-rose-950/70 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-medium"></div>

            <!-- Formulaire de connexion -->
            <form id="owner-login-form" class="space-y-3">
                <div>
                    <label for="owner-email" class="text-xs font-bold text-gray-700 dark:text-gray-300 block mb-1">
                        Adresse Email
                    </label>
                    <input
                        type="email"
                        id="owner-email"
                        placeholder="votre@email.com"
                        required
                        class="w-full text-xs p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white placeholder-gray-400 focus:outline-none focus:border-brand-orange"
                    />
                </div>

                <div>
                    <label for="owner-password" class="text-xs font-bold text-gray-700 dark:text-gray-300 block mb-1">
                        Mot de passe
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="owner-password"
                            placeholder="••••••••"
                            required
                            class="w-full text-xs p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white placeholder-gray-400 focus:outline-none focus:border-brand-orange pr-12"
                            />
                        <x-password-toggle target="owner-password" />
                    </div>
                </div>

                <button
                    type="submit"
                    id="btn-owner-login-submit"
                    class="w-full py-2.5 px-3 bg-gray-900 hover:bg-black dark:bg-white dark:hover:bg-gray-100 dark:text-brand-dark text-white text-xs font-bold rounded-brand transition-colors shadow-sm"
                >
                    Connexion
                </button>
            </form>
        </div>
    </div>
</div>
