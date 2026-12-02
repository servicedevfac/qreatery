@php
    $editInput = 'w-full p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white placeholder-gray-400 focus:outline-none focus:border-brand-orange';
    $editCancel = 'btn-close-modal px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-brand-dark dark:hover:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold rounded-brand transition-colors';
    $editSubmit = 'px-4 py-2 bg-brand-orange hover:bg-brand-orange-dark text-white font-bold rounded-brand transition-colors shadow-sm';
    $editError = 'hidden p-3 rounded-brand bg-rose-50 dark:bg-rose-950/70 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-medium';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
@endphp

<!-- Modifier une table -->
<div id="modal-edit-table" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-md w-full shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-brand-dark-border">
            <h3 class="text-base font-bold text-brand-text dark:text-white">Modifier la table</h3>
            <button type="button" class="btn-close-modal inline-flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-white p-1" data-modal="modal-edit-table" aria-label="Fermer">{!! $closeIcon !!}</button>
        </div>
        <div id="edit-table-error" class="{{ $editError }}"></div>
        <form id="form-edit-table" class="space-y-4 text-xs">
            <input type="hidden" id="edit-table-id">
            <div>
                <label for="edit-table-label" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Nom / Numéro de la table <span class="text-red-500">*</span></label>
                <input type="text" id="edit-table-label" required maxlength="80" class="{{ $editInput }}">
            </div>
            <div>
                <label for="edit-table-capacity" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Capacité (nombre de couverts) <span class="text-red-500">*</span></label>
                <input type="number" id="edit-table-capacity" required min="1" max="100" class="{{ $editInput }}">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="edit-table-is-active" class="rounded text-brand-orange focus:ring-brand-orange h-4 w-4">
                <label for="edit-table-is-active" class="text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">Table active et disponible pour le service</label>
            </div>
            <div class="pt-4 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end gap-2">
                <button type="button" class="{{ $editCancel }}" data-modal="modal-edit-table">Annuler</button>
                <button type="submit" id="btn-submit-edit-table" class="{{ $editSubmit }}">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modifier une catégorie -->
<div id="modal-edit-category" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-md w-full shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-brand-dark-border">
            <h3 class="text-base font-bold text-brand-text dark:text-white">Modifier la catégorie</h3>
            <button type="button" class="btn-close-modal inline-flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-white p-1" data-modal="modal-edit-category" aria-label="Fermer">{!! $closeIcon !!}</button>
        </div>
        <div id="edit-category-error" class="{{ $editError }}"></div>
        <form id="form-edit-category" class="space-y-4 text-xs">
            <input type="hidden" id="edit-cat-id">
            <div>
                <label for="edit-cat-name" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Nom de la catégorie <span class="text-red-500">*</span></label>
                <input type="text" id="edit-cat-name" required maxlength="120" class="{{ $editInput }}">
            </div>
            <div>
                <label for="edit-cat-desc" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Description (facultative)</label>
                <textarea id="edit-cat-desc" rows="2" class="{{ $editInput }}"></textarea>
            </div>
            <div>
                <label for="edit-cat-station" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Préparé par</label>
                <select id="edit-cat-station" class="{{ $editInput }}">
                    <option value="kitchen">La cuisine (plats, desserts…)</option>
                    <option value="bar">Le bar (boissons, cocktails…)</option>
                </select>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="edit-cat-is-active" class="rounded text-brand-orange focus:ring-brand-orange h-4 w-4">
                <label for="edit-cat-is-active" class="text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">Visible sur la carte</label>
            </div>
            <div class="pt-4 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end gap-2">
                <button type="button" class="{{ $editCancel }}" data-modal="modal-edit-category">Annuler</button>
                <button type="submit" id="btn-submit-edit-category" class="{{ $editSubmit }}">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modifier le rôle d'un membre -->
<div id="modal-edit-member" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-md w-full shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-brand-dark-border">
            <h3 class="text-base font-bold text-brand-text dark:text-white">Modifier le rôle</h3>
            <button type="button" class="btn-close-modal inline-flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-white p-1" data-modal="modal-edit-member" aria-label="Fermer">{!! $closeIcon !!}</button>
        </div>
        <div id="edit-member-error" class="{{ $editError }}"></div>
        <form id="form-edit-member" class="space-y-4 text-xs">
            <input type="hidden" id="edit-member-id">
            <p class="text-gray-600 dark:text-gray-300">Membre : <strong id="edit-member-name" class="text-brand-text dark:text-white"></strong></p>
            <div>
                <label for="edit-member-role" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Rôle <span class="text-red-500">*</span></label>
                <select id="edit-member-role" required class="{{ $editInput }}">
                    <option value="manager">Gérant (gestion du restaurant)</option>
                    <option value="cashier">Caissier (caisse et encaissements)</option>
                    <option value="kitchen">Cuisine (écran cuisine)</option>
                    <option value="waiter">Salle (commandes et appels des clients)</option>
                </select>
                <p class="mt-1 text-gray-500">Les droits du membre sont mis à jour selon le nouveau rôle.</p>
            </div>
            <div class="pt-4 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end gap-2">
                <button type="button" class="{{ $editCancel }}" data-modal="modal-edit-member">Annuler</button>
                <button type="submit" id="btn-submit-edit-member" class="{{ $editSubmit }}">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modifier les horaires d'ouverture -->
<div id="modal-edit-hours" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-lg w-full shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-brand-dark-border">
            <h3 class="text-base font-bold text-brand-text dark:text-white">Horaires d'ouverture</h3>
            <button type="button" class="btn-close-modal inline-flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-white p-1" data-modal="modal-edit-hours" aria-label="Fermer">{!! $closeIcon !!}</button>
        </div>
        <div id="edit-hours-error" class="{{ $editError }}"></div>
        <form id="form-edit-hours" class="space-y-3 text-xs">
            @foreach([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 0 => 'Dimanche'] as $dayNumber => $dayName)
                <div class="hours-row flex flex-wrap items-center gap-x-3 gap-y-2 py-2 border-b border-gray-100 dark:border-brand-dark-border last:border-0" data-day="{{ $dayNumber }}">
                    <span class="w-20 font-bold text-brand-text dark:text-white">{{ $dayName }}</span>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-gray-700 dark:text-gray-300">
                        <input type="checkbox" class="hours-closed rounded text-brand-orange focus:ring-brand-orange h-4 w-4">
                        <span>Fermé</span>
                    </label>
                    <div class="hours-times flex items-center gap-1.5 ml-auto">
                        <input type="time" class="hours-opens p-1.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white" aria-label="Ouverture {{ $dayName }}">
                        <span class="text-gray-400">à</span>
                        <input type="time" class="hours-closes p-1.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white" aria-label="Fermeture {{ $dayName }}">
                    </div>
                </div>
            @endforeach
            <p class="text-gray-500">L'heure de fermeture doit être après l'heure d'ouverture, le même jour.</p>
            <div class="pt-4 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end gap-2">
                <button type="button" class="{{ $editCancel }}" data-modal="modal-edit-hours">Annuler</button>
                <button type="submit" id="btn-submit-edit-hours" class="{{ $editSubmit }}">Enregistrer les horaires</button>
            </div>
        </form>
    </div>
</div>

<!-- Créer ou modifier un groupe d'options (cuisson, suppléments…) -->
<div id="modal-option-group" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg max-w-lg w-full shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-brand-dark-border">
            <h3 id="option-group-title" class="text-base font-bold text-brand-text dark:text-white">Nouveau groupe d'options</h3>
            <button type="button" class="btn-close-modal inline-flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-white p-1" data-modal="modal-option-group" aria-label="Fermer">{!! $closeIcon !!}</button>
        </div>
        <div id="option-group-error" class="{{ $editError }}"></div>
        <form id="form-option-group" class="space-y-4 text-xs" novalidate>
            <input type="hidden" id="option-group-id">
            <div>
                <label for="option-group-name" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Nom du groupe <span class="text-red-500">*</span></label>
                <input type="text" id="option-group-name" maxlength="120" placeholder="Ex : Suppléments, Cuisson, Sauces…" class="{{ $editInput }}">
            </div>

            <fieldset class="space-y-2">
                <legend class="font-bold text-gray-700 dark:text-gray-300 mb-1">Le client peut choisir</legend>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-2.5 rounded-brand border border-gray-200 dark:border-brand-dark-border cursor-pointer has-[:checked]:border-brand-orange has-[:checked]:bg-brand-light dark:has-[:checked]:bg-brand-orange/15">
                        <input type="radio" name="option_group_mode" value="single" class="text-brand-orange focus:ring-brand-orange" checked>
                        <span class="font-semibold text-gray-700 dark:text-gray-200">Un seul choix</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-brand border border-gray-200 dark:border-brand-dark-border cursor-pointer has-[:checked]:border-brand-orange has-[:checked]:bg-brand-light dark:has-[:checked]:bg-brand-orange/15">
                        <input type="radio" name="option_group_mode" value="multiple" class="text-brand-orange focus:ring-brand-orange">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">Plusieurs choix</span>
                    </label>
                </div>
                <div id="option-group-max-wrapper" class="hidden">
                    <label for="option-group-max" class="text-gray-600 dark:text-gray-300 block mb-1">Nombre de choix maximum</label>
                    <input type="number" id="option-group-max" min="1" max="50" value="3" class="{{ $editInput }}">
                </div>
                <label class="flex items-center gap-2 pt-1 cursor-pointer">
                    <input type="checkbox" id="option-group-required" class="rounded text-brand-orange focus:ring-brand-orange h-4 w-4">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Choix obligatoire (le client doit choisir au moins une option)</span>
                </label>
            </fieldset>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-gray-700 dark:text-gray-300">Options <span class="text-red-500">*</span></span>
                    <span class="text-gray-500">Supplément en FCFA (0 si inclus)</span>
                </div>
                <div id="option-group-rows" class="space-y-2"></div>
                <button type="button" id="btn-add-option-row" class="w-full h-10 rounded-brand border border-dashed border-gray-300 dark:border-brand-dark-border text-xs font-bold text-brand-orange hover:bg-brand-light dark:hover:bg-brand-orange/15 inline-flex items-center justify-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="3" d="M12 5v14M5 12h14"/></svg>
                    <span>Ajouter une option</span>
                </button>
            </div>

            <div class="space-y-2">
                <span class="font-bold text-gray-700 dark:text-gray-300 block">Proposer sur ces plats</span>
                <div id="option-group-products" class="max-h-44 overflow-y-auto rounded-brand border border-gray-200 dark:border-brand-dark-border divide-y divide-gray-100 dark:divide-brand-dark-border"></div>
            </div>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" id="option-group-active" class="rounded text-brand-orange focus:ring-brand-orange h-4 w-4" checked>
                <span class="font-semibold text-gray-700 dark:text-gray-300">Groupe visible pour les clients</span>
            </label>

            <div class="pt-4 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end gap-2">
                <button type="button" class="{{ $editCancel }}" data-modal="modal-option-group">Annuler</button>
                <button type="submit" id="btn-submit-option-group" class="{{ $editSubmit }}">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
