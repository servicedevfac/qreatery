<footer class="bg-[#0B0F19] border-t border-gray-800 text-gray-400 py-12 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-gray-800">
            
            <!-- Colonne 1 & 2 : Marque & Présentation -->
            <div class="lg:col-span-2 space-y-4">
                <a href="/" class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-brand bg-brand-orange text-white flex items-center justify-center font-black text-lg shadow-sm">
                        Q
                    </span>
                    <span class="font-black text-xl text-white tracking-tight">QREATERY</span>
                </a>
                <p class="text-xs sm:text-sm text-gray-400 leading-relaxed max-w-sm">
                    La solution tout-en-un pour gérer votre restaurant : menu par QR code, commandes à table, écran cuisine, caisse et suivi des ventes.
                </p>
                <div class="pt-2 text-xs text-gray-400 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Conçu pour les restaurants et maquis en Côte d'Ivoire et en Afrique de l'Ouest.</span>
                </div>
            </div>

            <!-- Colonne 3 : Navigation principale -->
            <div class="space-y-3">
                <h3 class="text-xs font-bold text-white uppercase tracking-wider">Navigation</h3>
                <ul class="space-y-2 text-xs">
                    <li><a href="#features" class="hover:text-brand-orange transition-colors">Fonctionnalités</a></li>
                    <li><a href="#showcase" class="hover:text-brand-orange transition-colors">Démonstration</a></li>
                    <li><a href="#how-it-works" class="hover:text-brand-orange transition-colors">Comment ça marche</a></li>
                    <li><a href="#benefits" class="hover:text-brand-orange transition-colors">Avantages</a></li>
                    <li><a href="#pricing" class="hover:text-brand-orange transition-colors">Tarifs & Abonnements</a></li>
                    <li><a href="#faq" class="hover:text-brand-orange transition-colors">Questions fréquentes</a></li>
                </ul>
            </div>

            <!-- Colonne 4 : Démonstrations en direct -->
            <div class="space-y-3">
                <h3 class="text-xs font-bold text-white uppercase tracking-wider">Accès Démo</h3>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="/?restaurant=restaurant-repos" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>Menu Client Mobile</span>
                        </a>
                    </li>
                    <li>
                        <a href="/?view=pos" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            <span>Caisse Tactile POS</span>
                        </a>
                    </li>
                    <li>
                        <a href="/?view=kds" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                            <span>Écran Cuisine KDS</span>
                        </a>
                    </li>
                    <li>
                        <a href="/?view=restaurant" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Gestion Restaurant</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Colonne 5 : Contact & Espace pro -->
            @php
                $contact = config('qreatery.contact');
                $whatsappDigits = preg_replace('/\D+/', '', (string) ($contact['whatsapp'] ?? ''));
            @endphp
            <div id="contact" class="space-y-3 scroll-mt-20">
                <h3 class="text-xs font-bold text-white uppercase tracking-wider">Nous contacter</h3>
                <ul class="space-y-2 text-xs">
                    @if(!empty($contact['email']))
                        <li>
                            <a href="mailto:{{ $contact['email'] }}" class="hover:text-brand-orange transition-colors flex items-center gap-1.5 break-all">
                                <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>{{ $contact['email'] }}</span>
                            </a>
                        </li>
                    @endif
                    @if(!empty($contact['phone']))
                        <li>
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>{{ $contact['phone'] }}</span>
                            </a>
                        </li>
                    @endif
                    @if($whatsappDigits)
                        <li>
                            <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="hover:text-brand-orange transition-colors flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <span>WhatsApp</span>
                            </a>
                        </li>
                    @endif
                    @if(!empty($contact['address']))
                        <li class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ $contact['address'] }}</span>
                        </li>
                    @endif
                    <li class="pt-2">
                        <a href="/login" class="text-brand-orange hover:text-brand-orange-dark font-bold transition-colors inline-flex items-center gap-1">
                            <span>Connexion à votre espace</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </li>
                </ul>
            </div>

        </div>

        <!-- Bas de page : Copyright -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-400">
            <div>
                © {{ date('Y') }} Qreatery. Tous droits réservés.
            </div>
            <div class="flex items-center gap-4">
                <span>Logiciel de gestion pour restaurants et maquis</span>
            </div>
        </div>
    </div>
</footer>
