/**
 * Qreatery — Espace Gestion Interne Propriétaire de Restaurant
 * JavaScript natif complet pour interactions, modales, CRUD RESTful et gestion opérationnelle en direct.
 */

import { initRestaurantLiveUpdates } from './restaurant-live.js';

document.addEventListener('DOMContentLoaded', function () {
    var ctx = window.QreateryContext || {};
    var restaurantId = ctx.restaurantId || 1;
    var restaurantSlug = ctx.restaurantSlug || 'restaurant-repos';
    var csrfToken = ctx.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function currencyLabel() {
        var code = String(ctx.currency || 'XOF').toUpperCase();
        return code === 'XOF' ? 'FCFA' : code;
    }

    /* ==========================================================
     * 0. SYSTÈME DE MODALES ET NOTIFICATIONS TOAST
     * ========================================================== */
    function openModal(modalId) {
        var modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    /**
     * Clic délégué au document : continue de fonctionner sur les éléments
     * remplacés par les mises à jour en direct (data-live-region).
     */
    function onClickDelegated(selector, handler) {
        document.addEventListener('click', function (e) {
            var target = e.target.closest(selector);
            if (target) handler.call(target, e);
        });
    }

    document.querySelectorAll('.btn-close-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modalId = this.getAttribute('data-modal');
            if (modalId) closeModal(modalId);
        });
    });

    // Toutes les fenêtres se ferment aussi avec la touche Échap ou un clic sur le fond sombre.
    document.querySelectorAll('[id^="modal-"].fixed.inset-0').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal(modal.id);
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var open = Array.prototype.slice.call(document.querySelectorAll('[id^="modal-"].fixed.inset-0'))
            .filter(function (modal) { return !modal.classList.contains('hidden'); });
        if (open.length) closeModal(open[open.length - 1].id);
    });

    function showToast(message, type) {
        type = type || 'success';
        if (window.showToast) {
            window.showToast(message, type);
            return;
        }

        var toast = document.createElement('div');
        toast.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-brand shadow-xl text-xs font-bold transition-all transform duration-300 flex items-center gap-2 ' +
            (type === 'success' ? 'bg-emerald-600 text-white' : (type === 'warning' ? 'bg-amber-500 text-white' : 'bg-red-600 text-white'));
        toast.textContent = message;
        document.body.appendChild(toast);

        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function () { toast.remove(); }, 300);
        }, 3500);
    }

    function requireAuth(actionCallback) {
        if (!ctx.isAuthenticated) {
            openModal('modal-owner-auth');
            return false;
        }
        if (actionCallback) actionCallback();
        return true;
    }

    /* ==========================================================
     * 1. AUTHENTIFICATION & SESSIONS PROPRIÉTAIRE
     * ========================================================== */
    var btnOpenAuth = document.getElementById('btn-open-owner-auth');
    var btnCloseAuth = document.getElementById('btn-close-owner-auth');
    var authErrorBox = document.getElementById('owner-auth-error');
    var loginForm = document.getElementById('owner-login-form');
    var btnLogout = document.getElementById('btn-owner-logout');

    if (btnOpenAuth) btnOpenAuth.addEventListener('click', function () { openModal('modal-owner-auth'); });
    if (btnCloseAuth) btnCloseAuth.addEventListener('click', function () { closeModal('modal-owner-auth'); });

    async function performLogin(email, password) {
        if (authErrorBox) authErrorBox.classList.add('hidden');
        try {
            var res = await fetch('/api/v1/auth/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({ email: email, password: password })
            });

            if (!res.ok) {
                var errData = await res.json().catch(function () { return {}; });
                if (authErrorBox) {
                    authErrorBox.textContent = errData.message || 'Identifiants incorrects.';
                    authErrorBox.classList.remove('hidden');
                }
                return;
            }

            closeModal('modal-owner-auth');
            showToast('Connexion réussie ! Chargement de votre espace...', 'success');
            setTimeout(function () {
                window.location.reload();
            }, 600);
        } catch (err) {
            console.error('Erreur login:', err);
            if (authErrorBox) {
                authErrorBox.textContent = 'Erreur réseau lors de la tentative de connexion.';
                authErrorBox.classList.remove('hidden');
            }
        }
    }

    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var email = document.getElementById('owner-email')?.value;
            var password = document.getElementById('owner-password')?.value;
            performLogin(email, password);
        });
    }

    if (btnLogout) {
        btnLogout.addEventListener('click', async function () {
            try {
                await fetch('/api/v1/auth/logout', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin'
                });
            } catch (e) { }
            window.location.reload();
        });
    }

    /* ==========================================================
     * 2. SÉLECTEUR D'ÉTABLISSEMENT ACTIF & REFRESH
     * ========================================================== */
    var restoSwitcher = document.getElementById('restaurant-switcher');
    if (restoSwitcher) {
        restoSwitcher.addEventListener('change', function () {
            var selectedSlug = this.value;
            var currentSection = ctx.activeSection || 'dashboard';
            window.location.href = '?view=restaurant&restaurant=' + encodeURIComponent(selectedSlug) + '&section=' + encodeURIComponent(currentSection);
        });
    }

    var refreshBtn = document.getElementById('btn-refresh-restaurant');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            window.location.reload();
        });
    }

    /* ==========================================================
     * 3. ONGLETS DE LA CARTE / MENU (Plats, Catégories, Options)
     * ========================================================== */
    var menuTabBtns = document.querySelectorAll('.menu-tab-btn');
    var menuTabContents = document.querySelectorAll('.menu-tab-content');

    menuTabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetTab = this.getAttribute('data-tab');

            menuTabBtns.forEach(function (b) {
                b.classList.remove('bg-white', 'dark:bg-brand-dark-card', 'text-brand-orange', 'shadow-xs');
                b.classList.add('text-gray-600', 'dark:text-gray-400');
            });
            this.classList.add('bg-white', 'dark:bg-brand-dark-card', 'text-brand-orange', 'shadow-xs');
            this.classList.remove('text-gray-600', 'dark:text-gray-400');

            menuTabContents.forEach(function (content) {
                if (content.id === targetTab) {
                    content.classList.remove('hidden');
                } else {
                    content.classList.add('hidden');
                }
            });
        });
    });

    /* ==========================================================
     * 4. GESTION DES PRODUITS / PLATS DU MENU
     * ========================================================== */
    var searchInput = document.getElementById('filter-product-search');
    var catBtns = document.querySelectorAll('.filter-cat-btn');
    var productCards = document.querySelectorAll('.product-card');

    var currentCatFilter = '';
    var currentSearchText = '';

    function filterProducts() {
        productCards.forEach(function (card) {
            var name = card.getAttribute('data-name') || '';
            var catId = card.getAttribute('data-category-id') || '';

            var matchSearch = !currentSearchText || name.includes(currentSearchText);
            var matchCat = !currentCatFilter || catId === currentCatFilter;

            if (matchSearch && matchCat) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearchText = this.value.trim().toLowerCase();
            filterProducts();
        });
    }

    catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            catBtns.forEach(function (b) {
                b.classList.remove('bg-brand-orange', 'text-white', 'font-bold');
                b.classList.add('bg-gray-100', 'dark:bg-brand-dark', 'text-gray-600', 'dark:text-gray-400', 'font-semibold');
            });
            this.classList.add('bg-brand-orange', 'text-white', 'font-bold');
            this.classList.remove('bg-gray-100', 'dark:bg-brand-dark', 'text-gray-600', 'dark:text-gray-400', 'font-semibold');

            currentCatFilter = this.getAttribute('data-category') || '';
            filterProducts();
        });
    });

    // Bascule rapide de disponibilité
    document.querySelectorAll('.toggle-product-availability').forEach(function (checkbox) {
        checkbox.addEventListener('change', async function () {
            var productId = this.getAttribute('data-id');
            var isAvailable = this.checked;
            var label = this.closest('label').querySelector('.availability-label');

            if (label) {
                label.textContent = isAvailable ? 'En stock' : 'Rupture';
                if (isAvailable) {
                    label.classList.add('text-emerald-600', 'dark:text-emerald-400');
                    label.classList.remove('text-gray-400');
                } else {
                    label.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                    label.classList.add('text-gray-400');
                }
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/products/' + productId, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ is_available: isAvailable })
                });

                if (res.status === 401) {
                    openModal('modal-owner-auth');
                    return;
                }
                if (!res.ok) {
                    showToast('Erreur lors du changement de disponibilité', 'error');
                } else {
                    showToast(isAvailable ? 'Plat remis en stock' : 'Plat marqué en rupture', 'success');
                }
            } catch (err) {
                console.error('Erreur disponibilité:', err);
            }
        });
    });

    // Ajout d'un nouveau plat
    var btnOpenCreateProduct = document.getElementById('btn-open-create-product');
    var formCreateProduct = document.getElementById('form-create-product');
    var createProductError = document.getElementById('create-product-error');

    if (btnOpenCreateProduct) {
        btnOpenCreateProduct.addEventListener('click', function () {
            requireAuth(function () {
                openModal('modal-create-product');
            });
        });
    }

    if (formCreateProduct) {
        formCreateProduct.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (createProductError) createProductError.classList.add('hidden');

            var name = document.getElementById('prod-name')?.value.trim();
            var categoryId = document.getElementById('prod-category')?.value || null;
            var price = parseFloat(document.getElementById('prod-price')?.value) || 0;
            var prepTime = parseInt(document.getElementById('prod-prep-time')?.value) || null;
            var description = document.getElementById('prod-desc')?.value.trim() || null;
            var isAvailable = document.getElementById('prod-available')?.checked ?? true;

            var payload = {
                name: name,
                category_id: categoryId ? parseInt(categoryId) : null,
                price_minor: Math.round(price * 100),
                preparation_minutes: prepTime,
                description: description,
                is_available: isAvailable,
                status: 'active'
            };

            var submitBtn = document.getElementById('btn-submit-create-product');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Enregistrement...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/products', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    closeModal('modal-create-product');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var data = await res.json().catch(function () { return {}; });
                    var errorMsg = data.message || 'Impossible de créer le plat.';
                    if (data.errors) {
                        errorMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    if (createProductError) {
                        createProductError.innerHTML = errorMsg;
                        createProductError.classList.remove('hidden');
                    }
                    return;
                }

                closeModal('modal-create-product');
                showToast('Nouveau plat "' + name + '" ajouté avec succès !', 'success');
                setTimeout(function () { window.location.reload(); }, 800);
            } catch (err) {
                console.error('Erreur création produit:', err);
                if (createProductError) {
                    createProductError.textContent = 'Erreur réseau lors de la création.';
                    createProductError.classList.remove('hidden');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Enregistrer le plat';
                }
            }
        });
    }

    // Modification d'un plat
    var formEditProduct = document.getElementById('form-edit-product');
    var editProductError = document.getElementById('edit-product-error');

    document.querySelectorAll('.btn-edit-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            requireAuth(function () {
                var id = btn.getAttribute('data-id');
                var name = btn.getAttribute('data-name');
                var catId = btn.getAttribute('data-category-id') || '';
                var price = btn.getAttribute('data-price') || '0';
                var prep = btn.getAttribute('data-prep') || '';
                var desc = btn.getAttribute('data-desc') || '';
                var available = btn.getAttribute('data-available') === '1';

                document.getElementById('edit-prod-id').value = id;
                document.getElementById('edit-prod-name').value = name;
                document.getElementById('edit-prod-category').value = catId;
                document.getElementById('edit-prod-price').value = price;
                document.getElementById('edit-prod-prep-time').value = prep;
                document.getElementById('edit-prod-desc').value = desc;
                document.getElementById('edit-prod-available').checked = available;

                openModal('modal-edit-product');
            });
        });
    });

    if (formEditProduct) {
        formEditProduct.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (editProductError) editProductError.classList.add('hidden');

            var id = document.getElementById('edit-prod-id')?.value;
            var name = document.getElementById('edit-prod-name')?.value.trim();
            var categoryId = document.getElementById('edit-prod-category')?.value || null;
            var price = parseFloat(document.getElementById('edit-prod-price')?.value) || 0;
            var prepTime = parseInt(document.getElementById('edit-prod-prep-time')?.value) || null;
            var description = document.getElementById('edit-prod-desc')?.value.trim() || null;
            var isAvailable = document.getElementById('edit-prod-available')?.checked ?? true;

            var payload = {
                name: name,
                category_id: categoryId ? parseInt(categoryId) : null,
                price_minor: Math.round(price * 100),
                preparation_minutes: prepTime,
                description: description,
                is_available: isAvailable
            };

            var submitBtn = document.getElementById('btn-submit-edit-product');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Mise à jour...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/products/' + id, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    closeModal('modal-edit-product');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var data = await res.json().catch(function () { return {}; });
                    var errorMsg = data.message || 'Impossible de mettre à jour le plat.';
                    if (data.errors) {
                        errorMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    if (editProductError) {
                        editProductError.innerHTML = errorMsg;
                        editProductError.classList.remove('hidden');
                    }
                    return;
                }

                closeModal('modal-edit-product');
                showToast('Plat "' + name + '" mis à jour avec succès !', 'success');
                setTimeout(function () { window.location.reload(); }, 800);
            } catch (err) {
                console.error('Erreur mise à jour produit:', err);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Mettre à jour';
                }
            }
        });
    }

    // Suppression d'un plat
    document.querySelectorAll('.btn-delete-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name') || 'ce plat';
            var card = this.closest('.product-card');

            requireAuth(async function () {
                if (!confirm('Voulez-vous vraiment supprimer le plat "' + name + '" du menu ?')) {
                    return;
                }

                try {
                    var res = await fetch('/api/v1/restaurants/' + restaurantId + '/products/' + id, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin'
                    });

                    if (res.status === 401) {
                        openModal('modal-owner-auth');
                        return;
                    }

                    if (res.ok) {
                        showToast('Plat "' + name + '" supprimé.', 'success');
                        if (card) {
                            card.style.opacity = '0';
                            card.style.transform = 'scale(0.95)';
                            card.style.transition = 'all 0.3s ease';
                            setTimeout(function () { card.remove(); }, 300);
                        }
                    } else {
                        showToast('Impossible de supprimer ce plat.', 'error');
                    }
                } catch (err) {
                    console.error('Erreur suppression produit:', err);
                }
            });
        });
    });

    /* ==========================================================
     * 5. GESTION DES CATÉGORIES
     * ========================================================== */
    var btnOpenCreateCategory = document.getElementById('btn-open-create-category');
    var formCreateCategory = document.getElementById('form-create-category');
    var createCategoryError = document.getElementById('create-category-error');

    if (btnOpenCreateCategory) {
        btnOpenCreateCategory.addEventListener('click', function () {
            requireAuth(function () {
                openModal('modal-create-category');
            });
        });
    }

    if (formCreateCategory) {
        formCreateCategory.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (createCategoryError) createCategoryError.classList.add('hidden');

            var name = document.getElementById('cat-name')?.value.trim();
            var description = document.getElementById('cat-desc')?.value.trim() || null;
            var station = document.getElementById('cat-station')?.value || 'kitchen';

            var submitBtn = document.getElementById('btn-submit-create-category');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Création...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/categories', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ name: name, description: description, preparation_station: station, is_active: true })
                });

                if (res.status === 401) {
                    closeModal('modal-create-category');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var data = await res.json().catch(function () { return {}; });
                    var errorMsg = data.message || 'Impossible de créer la catégorie.';
                    if (data.errors) {
                        errorMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    if (createCategoryError) {
                        createCategoryError.innerHTML = errorMsg;
                        createCategoryError.classList.remove('hidden');
                    }
                    return;
                }

                closeModal('modal-create-category');
                showToast('Catégorie "' + name + '" créée !', 'success');
                setTimeout(function () { window.location.reload(); }, 800);
            } catch (err) {
                console.error('Erreur création catégorie:', err);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Créer la catégorie';
                }
            }
        });
    }

    // Suppression catégorie
    document.querySelectorAll('.btn-delete-category').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name') || 'cette catégorie';
            var row = document.querySelector('[data-category-row="' + id + '"]');

            requireAuth(async function () {
                if (!confirm('Voulez-vous vraiment supprimer la catégorie "' + name + '" ?')) {
                    return;
                }

                try {
                    var res = await fetch('/api/v1/restaurants/' + restaurantId + '/categories/' + id, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin'
                    });

                    if (res.status === 401) {
                        openModal('modal-owner-auth');
                        return;
                    }

                    if (res.ok) {
                        showToast('Catégorie "' + name + '" supprimée.', 'success');
                        if (row) {
                            row.style.opacity = '0';
                            setTimeout(function () { row.remove(); }, 300);
                        }
                    } else {
                        showToast('Impossible de supprimer cette catégorie.', 'error');
                    }
                } catch (err) {
                    console.error('Erreur suppression catégorie:', err);
                }
            });
        });
    });

    /* ==========================================================
     * 6. GESTION DES TABLES & PLAN DE SALLE
     * ========================================================== */
    var btnOpenCreateTable = document.getElementById('btn-open-create-table');
    var formCreateTable = document.getElementById('form-create-table');
    var createTableError = document.getElementById('create-table-error');

    if (btnOpenCreateTable) {
        btnOpenCreateTable.addEventListener('click', function () {
            requireAuth(function () {
                if (createTableError) createTableError.classList.add('hidden');
                if (formCreateTable) formCreateTable.reset();
                openModal('modal-create-table');
            });
        });
    }

    if (formCreateTable) {
        formCreateTable.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (createTableError) createTableError.classList.add('hidden');

            var label = document.getElementById('table-label')?.value.trim();
            var capacity = parseInt(document.getElementById('table-capacity')?.value) || 4;
            var isActive = document.getElementById('table-is-active')?.checked ?? true;

            var submitBtn = document.getElementById('btn-submit-create-table');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Création...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/tables', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ label: label, capacity: capacity, is_active: isActive })
                });

                if (res.status === 401) {
                    closeModal('modal-create-table');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var data = await res.json().catch(function () { return {}; });
                    var errorMsg = data.message || 'Impossible de créer la table.';
                    if (data.errors) {
                        errorMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    if (createTableError) {
                        createTableError.innerHTML = errorMsg;
                        createTableError.classList.remove('hidden');
                    }
                    return;
                }

                closeModal('modal-create-table');
                showToast('Table "' + label + '" créée avec succès !', 'success');
                setTimeout(function () { window.location.reload(); }, 800);
            } catch (err) {
                console.error('Erreur création table:', err);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Créer la table';
                }
            }
        });
    }

    // Libérer une table occupée (Fermer la session)
    onClickDelegated('.btn-close-table', function () {
        var id = this.getAttribute('data-id');
        var label = this.getAttribute('data-label') || 'cette table';
        var card = this.closest('.table-card');

        requireAuth(async function () {
            if (!confirm('Voulez-vous libérer la ' + label + ' ? Les commandes actives de cette table seront clôturées.')) {
                return;
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/tables/' + id + '/close', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin'
                });

                if (res.status === 401) {
                    openModal('modal-owner-auth');
                    return;
                }

                if (res.ok) {
                    showToast(label + ' libérée avec succès !', 'success');
                    setTimeout(function () { window.location.reload(); }, 800);
                } else {
                    var data = await res.json();
                    showToast(data.message || 'Impossible de libérer la table.', 'error');
                }
            } catch (err) {
                console.error('Erreur libération table:', err);
            }
        });
    });

    // Supprimer une table
    onClickDelegated('.btn-delete-table', function () {
        var id = this.getAttribute('data-id');
        var label = this.getAttribute('data-label') || 'cette table';
        var card = this.closest('.table-card');

        requireAuth(async function () {
            if (!confirm('Voulez-vous supprimer définitivement la ' + label + ' ?')) {
                return;
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/tables/' + id, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin'
                });

                if (res.status === 401) {
                    openModal('modal-owner-auth');
                    return;
                }

                if (res.ok) {
                    showToast(label + ' supprimée.', 'success');
                    if (card) {
                        card.style.opacity = '0';
                        setTimeout(function () { card.remove(); }, 300);
                    }
                } else {
                    showToast('Impossible de supprimer cette table.', 'error');
                }
            } catch (err) {
                console.error('Erreur suppression table:', err);
            }
        });
    });

    /* ==========================================================
     * 7. FILTRES ET GESTION DES COMMANDES
     * ========================================================== */
    var orderSearchInput = document.getElementById('order-search-input');
    var filterModeBtns = document.querySelectorAll('.filter-mode-btn');
    var filterStatusBtns = document.querySelectorAll('.filter-status-btn');

    var currentOrderMode = '';
    var currentOrderStatus = '';
    var currentOrderSearch = '';

    function filterOrders() {
        document.querySelectorAll('.order-row').forEach(function (row) {
            var num = row.getAttribute('data-number') || '';
            var customer = row.getAttribute('data-customer') || '';
            var mode = row.getAttribute('data-mode') || '';
            var status = row.getAttribute('data-status') || '';

            var matchSearch = !currentOrderSearch || num.includes(currentOrderSearch) || customer.includes(currentOrderSearch);
            var matchMode = !currentOrderMode || mode === currentOrderMode;
            var matchStatus = !currentOrderStatus || status === currentOrderStatus;

            if (matchSearch && matchMode && matchStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    if (orderSearchInput) {
        orderSearchInput.addEventListener('input', function () {
            currentOrderSearch = this.value.trim().toLowerCase();
            filterOrders();
        });
    }

    // Filtres : l'onglet actif prend un fond plein et foncé avec un texte blanc. On repart toujours
    // des classes d'origine du bouton, pour ne jamais mélanger texte blanc et fond pâle.
    var activeFilterClasses = {
        '': 'bg-brand-orange text-white border border-brand-orange',
        all: 'bg-brand-orange text-white border border-brand-orange',
        dine_in: 'bg-brand-orange text-white',
        takeaway: 'bg-brand-orange text-white',
        pending: 'bg-amber-600 text-white border border-amber-600',
        accepted: 'bg-blue-600 text-white border border-blue-600',
        preparing: 'bg-purple-600 text-white border border-purple-600',
        ready: 'bg-emerald-600 text-white border border-emerald-600',
        served: 'bg-gray-700 text-white border border-gray-700',
        cancelled: 'bg-red-600 text-white border border-red-600',
    };

    function activateFilterButton(buttons, active, key) {
        buttons.forEach(function (b) {
            if (!b.dataset.baseClass) {
                // Classes d'origine sans état actif (le bouton « Toutes » est actif au chargement).
                b.dataset.baseClass = b.className
                    .replace(/\bbg-brand-orange\b/g, '')
                    .replace(/\btext-white\b/g, '')
                    .replace(/\bfont-bold\b/g, 'font-semibold');
                if (!/\bbg-/.test(b.dataset.baseClass)) {
                    b.dataset.baseClass += ' bg-gray-100 text-gray-700 dark:bg-brand-dark dark:text-gray-300 border border-gray-200 dark:border-brand-dark-border';
                }
            }
            b.className = b.dataset.baseClass;
            b.setAttribute('aria-pressed', 'false');
        });

        var base = active.dataset.baseClass
            .split(/\s+/)
            .filter(function (c) {
                if (!c || c === 'border' || c === 'font-semibold') return false;
                if (/^text-(xs|sm|base|lg|xl|\[)/.test(c)) return true; // taille du texte : on la garde
                return !/^(dark:)?(hover:)?(dark:)?(bg|text|border)-/.test(c);
            })
            .join(' ');
        active.className = base + ' font-bold shadow-sm ' + (activeFilterClasses[key] || activeFilterClasses['']);
        active.setAttribute('aria-pressed', 'true');
    }

    filterModeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentOrderMode = this.getAttribute('data-mode') || '';
            activateFilterButton(filterModeBtns, this, currentOrderMode || 'all');
            filterOrders();
        });
    });

    filterStatusBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentOrderStatus = this.getAttribute('data-status') || '';
            activateFilterButton(filterStatusBtns, this, currentOrderStatus || 'all');
            filterOrders();
        });
    });

    // Modale Détail & Transition de statut commande
    var modalOrder = document.getElementById('modal-order-detail');
    var modalOrderContent = document.getElementById('modal-order-content');
    var modalOrderNumber = document.getElementById('modal-order-number');
    var modalOrderDate = document.getElementById('modal-order-date');
    var btnCloseModal = document.getElementById('btn-close-order-modal');
    var btnCloseModalFooter = document.getElementById('btn-close-order-modal-footer');

    var openedOrderId = null;

    function closeOrderModal() {
        if (modalOrder) modalOrder.classList.add('hidden');
        openedOrderId = null;
    }

    if (btnCloseModal) btnCloseModal.addEventListener('click', closeOrderModal);
    if (btnCloseModalFooter) btnCloseModalFooter.addEventListener('click', closeOrderModal);

    onClickDelegated('.btn-view-order', function () {
        loadOrderDetail(this.getAttribute('data-id'), false);
    });

    /**
     * Charge le détail d'une commande dans la modale. En rechargement silencieux
     * (changement de statut reçu en direct), le contenu actuel reste affiché pendant le chargement.
     */
    async function loadOrderDetail(orderId, isSilentReload) {
        if (!modalOrder || !modalOrderContent) return;

        openedOrderId = String(orderId);
        modalOrder.classList.remove('hidden');
        if (!isSilentReload) {
            modalOrderContent.innerHTML = '<div class="py-8 text-center text-gray-400 animate-pulse">Chargement des détails de la commande...</div>';
        }

        try {
            var res = await fetch('/api/v1/restaurants/' + restaurantId + '/orders/' + orderId, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!res.ok) {
                modalOrderContent.innerHTML = '<div class="p-4 bg-red-50 text-red-700 rounded">Impossible de charger la commande.</div>';
                return;
            }

            var data = await res.json();
            var order = data.data;

            if (modalOrderNumber) modalOrderNumber.textContent = 'Commande #' + String(order.number || order.id).slice(-4);
            if (modalOrderDate) {
                var tableLabel = String(order.table?.label || '').trim();
                if (/^\d+$/.test(tableLabel)) tableLabel = 'Table ' + tableLabel;
                modalOrderDate.textContent = (order.mode === 'dine_in' ? 'Sur place' + (tableLabel ? ' (' + tableLabel + ')' : '') : 'À emporter') +
                    ' • ' + (order.customer_name || 'Client sans nom');
            }
            var prepLabels = { pending: 'En attente', accepted: 'Acceptée', preparing: 'En cuisine', ready: 'Prête', served: 'Servie', completed: 'Terminée', cancelled: 'Annulée', rejected: 'Refusée' };
            var paymentLabels = { paid: 'Payée', partially_paid: 'Paiement partiel', refunded: 'Remboursée', partially_refunded: 'Remboursement partiel' };

            var itemsHtml = '';
            if (order.items && order.items.length) {
                itemsHtml = order.items.map(function (item) {
                    var optionsText = '';
                    if (item.options && item.options.length) {
                        optionsText = '<div class="text-[13px] text-gray-400 mt-0.5">' + item.options.map(function (o) { return o.name; }).join(', ') + '</div>';
                    }
                    return '<div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-brand-dark-border">' +
                        '<div><span class="font-bold">' + item.quantity + 'x</span> ' + item.product_name + optionsText + '</div>' +
                        '<div class="font-bold">' + ((item.line_total_minor || 0) / 100).toLocaleString('fr-FR') + ' ' + currencyLabel() + '</div>' +
                        '</div>';
                }).join('');
            }

            // Génération des boutons d'actions selon le statut
            var statusActionsHtml = '<div class="pt-3 border-t border-gray-200 dark:border-brand-dark-border flex flex-wrap items-center gap-2">';
            var prepStatus = order.preparation_status;

            if (prepStatus === 'pending') {
                statusActionsHtml += '<button type="button" class="btn-change-order-status px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-brand text-xs shadow-xs" data-id="' + order.id + '" data-status="accepted">Accepter la commande</button>';
                statusActionsHtml += '<button type="button" class="btn-change-order-status px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white font-bold rounded-brand text-xs shadow-xs" data-id="' + order.id + '" data-status="cancelled">Refuser la commande</button>';
            } else if (prepStatus === 'accepted') {
                statusActionsHtml += '<button type="button" class="btn-change-order-status px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-brand text-xs shadow-xs" data-id="' + order.id + '" data-status="preparing">Passer en préparation (Cuisine)</button>';
            } else if (prepStatus === 'preparing') {
                statusActionsHtml += '<button type="button" class="btn-change-order-status px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-brand text-xs shadow-xs" data-id="' + order.id + '" data-status="ready">Marquer comme prête</button>';
            } else if (prepStatus === 'ready') {
                statusActionsHtml += '<button type="button" class="btn-change-order-status px-3 py-1.5 bg-gray-800 hover:bg-black text-white font-bold rounded-brand text-xs shadow-xs" data-id="' + order.id + '" data-status="served">Marquer comme servie</button>';
            }

            statusActionsHtml += '<a href="/api/v1/restaurants/' + restaurantId + '/orders/' + order.id + '/kitchen-ticket" target="_blank" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-brand-dark text-gray-700 dark:text-gray-200 font-bold rounded-brand text-xs border border-gray-200 dark:border-brand-dark-border transition-colors">Ticket Cuisine</a>';
            statusActionsHtml += '</div>';

            modalOrderContent.innerHTML =
                '<div class="space-y-4">' +
                '<div class="bg-gray-50 dark:bg-brand-dark p-3.5 rounded-brand space-y-2">' +
                '<div class="flex items-center justify-between text-xs text-gray-500"><span>Statut actuel :</span><span class="font-bold text-brand-orange">' + (prepLabels[order.preparation_status] || 'Inconnu') + '</span></div>' +
                '<div class="flex items-center justify-between text-xs text-gray-500"><span>Paiement :</span><span class="font-bold ' + (order.payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600') + '">' + (paymentLabels[order.payment_status] || 'En attente') + '</span></div>' +
                (order.notes ? '<div class="text-xs text-gray-500 bg-white dark:bg-brand-dark-card p-2 rounded border border-gray-200 dark:border-brand-dark-border"><strong>Remarque client :</strong> ' + order.notes + '</div>' : '') +
                '</div>' +
                '<div class="bg-gray-50 dark:bg-brand-dark p-3 rounded-brand">' +
                '<div class="flex items-center justify-between mb-2 font-bold text-xs uppercase tracking-wider text-gray-500"><span>Articles commandés</span><span>Sous-total</span></div>' +
                itemsHtml +
                '<div class="flex items-center justify-between pt-3 font-bold text-sm"><span>Total</span><span class="text-brand-orange text-base">' + ((order.total_minor || 0) / 100).toLocaleString('fr-FR') + ' ' + currencyLabel() + '</span></div>' +
                '</div>' +
                statusActionsHtml +
                '</div>';

            // Gestionnaire d'action de statut
            modalOrderContent.querySelectorAll('.btn-change-order-status').forEach(function (statusBtn) {
                statusBtn.addEventListener('click', async function () {
                    var oId = this.getAttribute('data-id');
                    var nextStatus = this.getAttribute('data-status');

                    requireAuth(async function () {
                        try {
                            var sRes = await fetch('/api/v1/restaurants/' + restaurantId + '/orders/' + oId + '/status', {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                credentials: 'same-origin',
                                body: JSON.stringify({ status: nextStatus })
                            });

                            if (sRes.status === 401) {
                                closeOrderModal();
                                openModal('modal-owner-auth');
                                return;
                            }

                            if (sRes.ok) {
                                showToast('Commande mise à jour : ' + (prepLabels[nextStatus] || nextStatus).toLowerCase(), 'success');
                                closeOrderModal();
                                if (liveUpdates) {
                                    liveUpdates.refresh();
                                } else {
                                    setTimeout(function () { window.location.reload(); }, 600);
                                }
                            } else {
                                showToast('Impossible de changer le statut de la commande.', 'error');
                            }
                        } catch (err) {
                            console.error('Erreur transition:', err);
                        }
                    });
                });
            });

        } catch (err) {
            console.error('Erreur chargement commande:', err);
            modalOrderContent.innerHTML = '<div class="p-4 bg-red-50 text-red-700 rounded">Erreur lors de la communication serveur.</div>';
        }
    }

    /* ==========================================================
     * 8. ACQUITTEMENT DES APPELS D'ASSISTANCE
     * ========================================================== */
    onClickDelegated('.btn-acknowledge-assistance', async function () {
        var id = this.getAttribute('data-id');
        var container = this.closest('.bg-amber-500\\/10');

        try {
            var res = await fetch('/api/v1/restaurants/' + restaurantId + '/assistance-requests/' + id, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({ status: 'acknowledged' })
            });

            if (res.ok && container) {
                showToast('Appel acquitté', 'success');
                container.style.opacity = '0';
                container.style.transition = 'opacity 0.3s ease';
                setTimeout(function () { container.remove(); }, 300);
            }
        } catch (err) {
            console.error('Erreur acquittement:', err);
        }
    });

    /* ==========================================================
     * 9. CONFIGURATION OPÉRATIONNELLE & ÉQUIPE
     * ========================================================== */
    var formSettings = document.getElementById('form-restaurant-settings');
    var settingsAlert = document.getElementById('settings-save-alert');

    if (formSettings) {
        formSettings.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (settingsAlert) settingsAlert.classList.add('hidden');

            var taxRate = parseFloat(document.getElementById('setting-tax-rate')?.value) || 0;
            var serviceFee = parseFloat(document.getElementById('setting-service-fee')?.value) || 0;
            var prepTime = parseInt(document.getElementById('setting-prep-time')?.value) || 20;

            var payload = {
                tax_rate: taxRate,
                service_fee_minor: Math.round(serviceFee * 100),
                estimated_preparation_minutes: prepTime
            };

            var saveBtn = document.getElementById('btn-save-settings');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.textContent = 'Enregistrement...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/configuration', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    openModal('modal-owner-auth');
                    return;
                }

                if (res.ok) {
                    showToast('Configuration enregistrée avec succès !', 'success');
                    if (settingsAlert) {
                        settingsAlert.className = 'p-2.5 rounded text-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200';
                        settingsAlert.textContent = 'Paramètres enregistrés et appliqués en direct sur les prochaines commandes.';
                        settingsAlert.classList.remove('hidden');
                    }
                } else {
                    showToast('Erreur lors de l\'enregistrement des paramètres', 'error');
                }
            } catch (err) {
                console.error('Erreur configuration:', err);
            } finally {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Enregistrer la configuration';
                }
            }
        });
    }

    // Ajout de membre d'équipe
    var btnOpenCreateMember = document.getElementById('btn-open-create-member');
    var formCreateMember = document.getElementById('form-create-member');
    var createMemberError = document.getElementById('create-member-error');

    if (btnOpenCreateMember) {
        btnOpenCreateMember.addEventListener('click', function () {
            requireAuth(function () {
                openModal('modal-create-member');
            });
        });
    }

    if (formCreateMember) {
        formCreateMember.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (createMemberError) createMemberError.classList.add('hidden');

            var name = document.getElementById('member-name')?.value.trim();
            var email = document.getElementById('member-email')?.value.trim();
            var role = document.getElementById('member-role')?.value;
            var payload = { name: name, email: email, role: role };

            var submitBtn = document.getElementById('btn-submit-create-member');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Ajout en cours...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/members', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    closeModal('modal-create-member');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var data = await res.json().catch(function () { return {}; });
                    var errorMsg = data.message || 'Impossible d\'ajouter ce membre.';
                    if (data.errors) {
                        errorMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    if (createMemberError) {
                        createMemberError.innerHTML = errorMsg;
                        createMemberError.classList.remove('hidden');
                    }
                    return;
                }

                var created = await res.json().catch(function () { return {}; });
                closeModal('modal-create-member');
                if (created.meta && created.meta.invitation_sent === false) {
                    showToast('Membre ajouté, mais l\'e-mail d\'invitation n\'a pas pu être envoyé. Vérifiez la configuration des e-mails, puis utilisez « Renvoyer l\'invitation ».', 'warning');
                    setTimeout(function () { window.location.reload(); }, 3500);
                } else {
                    showToast('Invitation envoyée à ' + email + ' : le collaborateur crée son compte depuis l\'e-mail reçu.', 'success');
                    setTimeout(function () { window.location.reload(); }, 800);
                }
            } catch (err) {
                console.error('Erreur membre:', err);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Ajouter le membre';
                }
            }
        });
    }

    // Renvoi de l'e-mail d'invitation à un collaborateur qui n'a pas encore créé son compte
    document.querySelectorAll('.btn-resend-invitation').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            var email = this.getAttribute('data-email') || 'ce collaborateur';
            var button = this;

            requireAuth(async function () {
                button.disabled = true;
                try {
                    var res = await fetch('/api/v1/restaurants/' + restaurantId + '/members/' + id + '/invitation', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin'
                    });

                    if (res.status === 401) {
                        openModal('modal-owner-auth');
                        return;
                    }

                    var data = await res.json().catch(function () { return {}; });
                    if (res.ok) {
                        showToast('Invitation renvoyée à ' + email + '.', 'success');
                    } else {
                        showToast(data.message || 'Impossible de renvoyer l\'invitation.', 'error');
                    }
                } catch (err) {
                    console.error('Erreur renvoi invitation:', err);
                    showToast('Erreur réseau : invitation non renvoyée.', 'error');
                } finally {
                    button.disabled = false;
                }
            });
        });
    });

    // Suppression de membre
    document.querySelectorAll('.btn-delete-member').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name') || 'ce membre';
            var row = document.querySelector('[data-member-row="' + id + '"]');

            requireAuth(async function () {
                if (!confirm('Retirer "' + name + '" de l\'équipe ? Ses accès seront révoqués.')) {
                    return;
                }

                try {
                    var res = await fetch('/api/v1/restaurants/' + restaurantId + '/members/' + id, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin'
                    });

                    if (res.status === 401) {
                        openModal('modal-owner-auth');
                        return;
                    }

                    if (res.ok) {
                        showToast('"' + name + '" a été retiré de l\'équipe.', 'success');
                        if (row) {
                            row.style.opacity = '0';
                            setTimeout(function () { row.remove(); }, 300);
                        }
                    } else {
                        showToast('Impossible de révoquer ce membre.', 'error');
                    }
                } catch (err) {
                    console.error('Erreur révocation membre:', err);
                }
            });
        });
    });

    /* ==========================================================
     * 11. GESTION DES TABLES ET CONFIGURATION DES QR CODES
     * ========================================================== */
    // 11.5 Modale de configuration générale des QR Codes
    var btnOpenQrConfig = document.getElementById('btn-open-qr-config');
    var triggerQrConfigBtns = document.querySelectorAll('.btn-trigger-qr-config');
    [btnOpenQrConfig, ...triggerQrConfigBtns].forEach(function (btn) {
        if (btn) {
            btn.addEventListener('click', function () {
                var errBox = document.getElementById('qr-config-error');
                if (errBox) errBox.classList.add('hidden');
                openModal('modal-qr-config');
            });
        }
    });

    var formQrConfig = document.getElementById('form-qr-config');
    if (formQrConfig) {
        formQrConfig.addEventListener('submit', async function (e) {
            e.preventDefault();
            var errBox = document.getElementById('qr-config-error');
            var submitBtn = document.getElementById('btn-submit-qr-config');
            if (errBox) errBox.classList.add('hidden');

            var allowTableOrdering = document.querySelector('input[name="allow_table_ordering"]:checked')?.value === '1';
            var allowWaiterCall = document.getElementById('cfg-allow-waiter-call')?.checked ?? true;
            var qrColor = document.querySelector('input[name="qr_color"]:checked')?.value || '#F97316';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Enregistrement...';
            }

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/configuration', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        qr_options: {
                            allow_table_ordering: allowTableOrdering,
                            allow_waiter_call: allowWaiterCall,
                            qr_color: qrColor,
                            display_logo: true
                        }
                    })
                });

                if (res.status === 401) {
                    closeModal('modal-qr-config');
                    openModal('modal-owner-auth');
                    return;
                }

                if (!res.ok) {
                    var errData = await res.json().catch(function () { return {}; });
                    if (errBox) {
                        errBox.textContent = errData.message || 'Erreur lors de l\'enregistrement des paramètres.';
                        errBox.classList.remove('hidden');
                    }
                    return;
                }

                closeModal('modal-qr-config');
                showToast('Configuration des QR Codes mise à jour avec succès !', 'success');
                setTimeout(function () { window.location.reload(); }, 600);
            } catch (err) {
                console.error('Erreur config QR:', err);
                if (errBox) {
                    errBox.textContent = 'Erreur réseau.';
                    errBox.classList.remove('hidden');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Enregistrer les paramètres';
                }
            }
        });
    }

    // 11.6 Régénération globale de tous les QR codes
    var btnRegenAll = document.getElementById('btn-regenerate-all-qr');
    if (btnRegenAll) {
        btnRegenAll.addEventListener('click', async function () {
            if (!confirm('Attention : cette action va révoquer TOUS les QR codes de tables existants et en générer de nouveaux. Les chevalets déjà imprimés ne fonctionneront plus. Voulez-vous continuer ?')) {
                return;
            }

            btnRegenAll.disabled = true;
            btnRegenAll.textContent = 'Régénération en cours...';

            try {
                var tableCards = document.querySelectorAll('.table-card');
                var promises = [];
                tableCards.forEach(function (card) {
                    var tableId = card.getAttribute('data-id');
                    promises.push(
                        fetch('/api/v1/restaurants/' + restaurantId + '/qr-codes', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({
                                type: 'table',
                                restaurant_table_id: tableId
                            })
                        })
                    );
                });

                await Promise.all(promises);
                closeModal('modal-qr-config');
                showToast('Tous les QR Codes de table ont été régénérés avec succès !', 'success');
                setTimeout(function () { window.location.reload(); }, 700);
            } catch (err) {
                console.error('Erreur régénération globale QR:', err);
                showToast('Erreur lors de la régénération.', 'error');
            } finally {
                btnRegenAll.disabled = false;
                btnRegenAll.textContent = 'Régénérer tout';
            }
        });
    }

    // 11.7 Modale individuelle : Gérer le QR Code d'une table
    var activeQrDetailState = {
        tableId: null,
        qrId: null,
        qrToken: null
    };

    onClickDelegated('.btn-config-table-qr', function () {
        var tableId = this.getAttribute('data-table-id');
        var tableLabel = this.getAttribute('data-table-label') || ('Table #' + tableId);
        var qrId = this.getAttribute('data-qr-id');
        var qrToken = this.getAttribute('data-qr-token') || '';

        activeQrDetailState = {
            tableId: tableId,
            qrId: qrId,
            qrToken: qrToken
        };

        var titleEl = document.getElementById('modal-table-qr-title');
        if (titleEl) titleEl.textContent = tableLabel;

        var tokenEl = document.getElementById('modal-qr-token-display');
        if (tokenEl) tokenEl.textContent = qrToken || 'Aucun';

        var fullUrl = window.location.origin + '/?qr=' + encodeURIComponent(qrToken);
        var urlInput = document.getElementById('modal-qr-url-input');
        if (urlInput) urlInput.value = fullUrl;

        var testLink = document.getElementById('modal-qr-test-link');
        if (testLink) testLink.href = '/?qr=' + encodeURIComponent(qrToken);

        var svgLink = document.getElementById('modal-qr-download-svg');
        if (svgLink) {
            svgLink.href = '/api/v1/restaurants/' + restaurantId + '/qr-codes/' + qrId + '/download?format=svg';
        }

        var pdfLink = document.getElementById('modal-qr-download-pdf');
        if (pdfLink) {
            pdfLink.href = '/api/v1/restaurants/' + restaurantId + '/qr-codes/' + qrId + '/download?format=pdf';
        }

        var previewImg = document.getElementById('modal-qr-preview-img');
        if (previewImg && qrId) {
            previewImg.src = '/api/v1/restaurants/' + restaurantId + '/qr-codes/' + qrId + '/download?format=svg&inline=1';
        }

        openModal('modal-table-qr-detail');
    });

    // 11.8 Copier l'URL du QR Code
    var btnCopyUrl = document.getElementById('btn-copy-qr-url');
    if (btnCopyUrl) {
        btnCopyUrl.addEventListener('click', function () {
            var urlInput = document.getElementById('modal-qr-url-input');
            if (urlInput && urlInput.value) {
                navigator.clipboard.writeText(urlInput.value).then(function () {
                    showToast('Lien du QR Code copié dans le presse-papier !', 'success');
                }).catch(function () {
                    urlInput.select();
                    document.execCommand('copy');
                    showToast('Lien copié !', 'success');
                });
            }
        });
    }

    // 11.9 Régénérer le QR Code individuel d'une table
    var btnRegenSingle = document.getElementById('btn-regenerate-single-qr');
    if (btnRegenSingle) {
        btnRegenSingle.addEventListener('click', async function () {
            if (!activeQrDetailState.qrId) return;

            if (!confirm('Régénérer le QR Code de cette table ? L\'ancien chevalet imprimé sera immédiatement révoqué.')) {
                return;
            }

            btnRegenSingle.disabled = true;
            btnRegenSingle.textContent = 'Régénération...';

            try {
                var res = await fetch('/api/v1/restaurants/' + restaurantId + '/qr-codes/' + activeQrDetailState.qrId + '/regeneration', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin'
                });

                if (res.status === 401) {
                    closeModal('modal-table-qr-detail');
                    openModal('modal-owner-auth');
                    return;
                }

                if (res.ok) {
                    showToast('Nouveau QR Code généré avec succès !', 'success');
                    closeModal('modal-table-qr-detail');
                    setTimeout(function () { window.location.reload(); }, 600);
                } else {
                    showToast('Impossible de régénérer ce QR Code.', 'error');
                }
            } catch (err) {
                console.error('Erreur régénération QR table:', err);
                showToast('Erreur réseau.', 'error');
            } finally {
                btnRegenSingle.disabled = false;
                btnRegenSingle.textContent = 'Régénérer ce jeton QR';
            }
        });
    }

    // 11.10 Générer un QR pour une table qui n'en a pas
    onClickDelegated('.btn-create-table-qr', async function () {
        var tableId = this.getAttribute('data-table-id');
        try {
            var res = await fetch('/api/v1/restaurants/' + restaurantId + '/qr-codes', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    type: 'table',
                    restaurant_table_id: tableId
                })
            });

            if (res.status === 401) {
                openModal('modal-owner-auth');
                return;
            }

            if (res.ok) {
                showToast('QR Code créé !', 'success');
                setTimeout(function () { window.location.reload(); }, 500);
            } else {
                var errData = await res.json().catch(function () { return {}; });
                showToast(errData.message || 'Erreur lors de la génération.', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Erreur réseau lors de la génération.', 'error');
        }
    });

    // Bascule du thème clair / sombre : gérée pour toute l'application dans partials/theme.blade.php.

    /* ==========================================================
     * 12. MODIFICATION : TABLES, CATÉGORIES, ÉQUIPE ET HORAIRES
     * ========================================================== */
    function setValue(id, value) {
        var el = document.getElementById(id);
        if (!el) return;
        if (el.type === 'checkbox') {
            el.checked = Boolean(value);
        } else {
            el.value = value == null ? '' : value;
        }
    }

    function showFormError(errorId, message) {
        var box = document.getElementById(errorId);
        if (!box) return;
        if (message) {
            box.textContent = message;
            box.classList.remove('hidden');
        } else {
            box.textContent = '';
            box.classList.add('hidden');
        }
    }

    // Envoie la modification, affiche l'erreur dans la fenêtre ou recharge la page en cas de succès.
    async function sendEdit(options) {
        showFormError(options.errorId, '');
        var submitBtn = document.getElementById(options.submitId);
        var initialLabel = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement...';
        }

        try {
            var res = await fetch(options.url, {
                method: options.method || 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify(options.body)
            });

            if (res.status === 401) {
                closeModal(options.modalId);
                openModal('modal-owner-auth');
                return;
            }

            if (!res.ok) {
                var data = await res.json().catch(function () { return {}; });
                var message = data.message || 'Impossible d\'enregistrer la modification.';
                if (data.errors) {
                    message = Object.values(data.errors).flat().join(' ');
                }
                showFormError(options.errorId, message);
                return;
            }

            closeModal(options.modalId);
            showToast(options.successMessage, 'success');
            setTimeout(function () { window.location.reload(); }, 700);
        } catch (err) {
            console.error('Erreur de modification :', err);
            showFormError(options.errorId, 'Erreur réseau : la modification n\'a pas été enregistrée.');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = initialLabel;
            }
        }
    }

    function openEditModal(modalId, errorId, fill) {
        requireAuth(function () {
            showFormError(errorId, '');
            fill();
            openModal(modalId);
        });
    }

    // 12.1 Tables
    onClickDelegated('.btn-edit-table', function () {
        var data = this.dataset;
        openEditModal('modal-edit-table', 'edit-table-error', function () {
            setValue('edit-table-id', data.id);
            setValue('edit-table-label', data.label);
            setValue('edit-table-capacity', data.capacity);
            setValue('edit-table-is-active', data.active === '1');
        });
    });

    var formEditTable = document.getElementById('form-edit-table');
    if (formEditTable) {
        formEditTable.addEventListener('submit', function (e) {
            e.preventDefault();
            var label = document.getElementById('edit-table-label').value.trim();
            sendEdit({
                url: '/api/v1/restaurants/' + restaurantId + '/tables/' + document.getElementById('edit-table-id').value,
                body: {
                    label: label,
                    capacity: parseInt(document.getElementById('edit-table-capacity').value, 10) || 1,
                    is_active: document.getElementById('edit-table-is-active').checked
                },
                modalId: 'modal-edit-table',
                errorId: 'edit-table-error',
                submitId: 'btn-submit-edit-table',
                successMessage: 'Table « ' + label + ' » mise à jour.'
            });
        });
    }

    // 12.2 Catégories
    document.querySelectorAll('.btn-edit-category').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var data = this.dataset;
            openEditModal('modal-edit-category', 'edit-category-error', function () {
                setValue('edit-cat-id', data.id);
                setValue('edit-cat-name', data.name);
                setValue('edit-cat-desc', data.description);
                setValue('edit-cat-station', data.station || 'kitchen');
                setValue('edit-cat-is-active', data.active === '1');
            });
        });
    });

    var formEditCategory = document.getElementById('form-edit-category');
    if (formEditCategory) {
        formEditCategory.addEventListener('submit', function (e) {
            e.preventDefault();
            var name = document.getElementById('edit-cat-name').value.trim();
            sendEdit({
                url: '/api/v1/restaurants/' + restaurantId + '/categories/' + document.getElementById('edit-cat-id').value,
                body: {
                    name: name,
                    description: document.getElementById('edit-cat-desc').value.trim() || null,
                    preparation_station: document.getElementById('edit-cat-station').value,
                    is_active: document.getElementById('edit-cat-is-active').checked
                },
                modalId: 'modal-edit-category',
                errorId: 'edit-category-error',
                submitId: 'btn-submit-edit-category',
                successMessage: 'Catégorie « ' + name + ' » mise à jour.'
            });
        });
    }

    // 12.3 Rôle d'un membre de l'équipe
    document.querySelectorAll('.btn-edit-member').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var data = this.dataset;
            openEditModal('modal-edit-member', 'edit-member-error', function () {
                setValue('edit-member-id', data.id);
                setValue('edit-member-role', data.role || 'waiter');
                var nameEl = document.getElementById('edit-member-name');
                if (nameEl) nameEl.textContent = data.name || '';
            });
        });
    });

    var formEditMember = document.getElementById('form-edit-member');
    if (formEditMember) {
        formEditMember.addEventListener('submit', function (e) {
            e.preventDefault();
            var roleSelect = document.getElementById('edit-member-role');
            sendEdit({
                url: '/api/v1/restaurants/' + restaurantId + '/members/' + document.getElementById('edit-member-id').value,
                method: 'PATCH',
                body: { role: roleSelect.value },
                modalId: 'modal-edit-member',
                errorId: 'edit-member-error',
                submitId: 'btn-submit-edit-member',
                successMessage: 'Rôle mis à jour : ' + roleSelect.options[roleSelect.selectedIndex].text.split(' (')[0] + '.'
            });
        });
    }

    // 12.4 Horaires d'ouverture
    function syncHoursRow(row) {
        var closed = row.querySelector('.hours-closed').checked;
        row.querySelectorAll('.hours-opens, .hours-closes').forEach(function (input) {
            input.disabled = closed;
            input.required = !closed;
        });
        row.querySelector('.hours-times').classList.toggle('opacity-40', closed);
    }

    document.querySelectorAll('#form-edit-hours .hours-closed').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            syncHoursRow(this.closest('.hours-row'));
        });
    });

    var btnOpenEditHours = document.getElementById('btn-open-edit-hours');
    if (btnOpenEditHours) {
        btnOpenEditHours.addEventListener('click', function () {
            var hours = [];
            try {
                hours = JSON.parse(this.getAttribute('data-hours') || '[]');
            } catch (err) {
                hours = [];
            }
            openEditModal('modal-edit-hours', 'edit-hours-error', function () {
                document.querySelectorAll('#form-edit-hours .hours-row').forEach(function (row) {
                    var day = parseInt(row.getAttribute('data-day'), 10);
                    var hour = hours.find(function (h) { return h.day_of_week === day; }) || {};
                    row.querySelector('.hours-closed').checked = Boolean(hour.is_closed);
                    row.querySelector('.hours-opens').value = hour.opens_at || '';
                    row.querySelector('.hours-closes').value = hour.closes_at || '';
                    syncHoursRow(row);
                });
            });
        });
    }

    var formEditHours = document.getElementById('form-edit-hours');
    if (formEditHours) {
        formEditHours.addEventListener('submit', function (e) {
            e.preventDefault();
            var hours = [];
            document.querySelectorAll('#form-edit-hours .hours-row').forEach(function (row) {
                var closed = row.querySelector('.hours-closed').checked;
                hours.push({
                    day_of_week: parseInt(row.getAttribute('data-day'), 10),
                    is_closed: closed,
                    opens_at: closed ? null : (row.querySelector('.hours-opens').value || null),
                    closes_at: closed ? null : (row.querySelector('.hours-closes').value || null)
                });
            });
            sendEdit({
                url: '/api/v1/restaurants/' + restaurantId + '/opening-hours',
                body: { hours: hours },
                modalId: 'modal-edit-hours',
                errorId: 'edit-hours-error',
                submitId: 'btn-submit-edit-hours',
                successMessage: 'Horaires d\'ouverture enregistrés.'
            });
        });
    }

    /* ==========================================================
     * 13. OPTIONS & SUPPLÉMENTS (groupes d'options des plats)
     * ========================================================== */
    // Le bouton de création en haut suit l'onglet actif.
    var menuHeaderCreateBtns = document.querySelectorAll('.menu-header-create');
    document.querySelectorAll('.menu-tab-btn').forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            var tab = this.getAttribute('data-tab');
            menuHeaderCreateBtns.forEach(function (btn) {
                var visible = btn.getAttribute('data-for-tab') === tab;
                btn.classList.toggle('hidden', !visible);
                btn.classList.toggle('inline-flex', visible);
            });
        });
    });

    // Après un enregistrement, la page se recharge sur l'onglet en cours (mémorisé dans l'adresse).
    document.querySelectorAll('.menu-tab-btn').forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            history.replaceState(null, '', '#' + this.getAttribute('data-tab'));
        });
    });
    if (/^#tab-(products|categories|options)$/.test(window.location.hash)) {
        var tabFromHash = document.querySelector('.menu-tab-btn[data-tab="' + window.location.hash.slice(1) + '"]');
        if (tabFromHash) tabFromHash.click();
    }

    var headerCreateCategory = document.querySelector('.js-header-create-category');
    if (headerCreateCategory) {
        headerCreateCategory.addEventListener('click', function () {
            var original = document.getElementById('btn-open-create-category');
            if (original) original.click();
        });
    }

    var optionGroupProducts = [];
    try {
        optionGroupProducts = JSON.parse(document.getElementById('option-group-products-data')?.textContent || '[]');
    } catch (err) {
        optionGroupProducts = [];
    }

    var optionRows = document.getElementById('option-group-rows');
    var optionGroupError = document.getElementById('option-group-error');

    function showOptionGroupError(message) {
        if (!optionGroupError) return;
        optionGroupError.textContent = message || '';
        optionGroupError.classList.toggle('hidden', !message);
    }

    function addOptionRow(name, price) {
        if (!optionRows) return;
        var row = document.createElement('div');
        row.className = 'option-row flex items-center gap-2';
        row.innerHTML =
            '<input type="text" class="option-row-name flex-1 min-w-0 p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white placeholder-gray-400 focus:outline-none focus:border-brand-orange" maxlength="120" placeholder="Ex : Fromage" aria-label="Nom de l\'option">' +
            '<div class="relative w-32 shrink-0">' +
                '<span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold">+</span>' +
                '<input type="number" class="option-row-price w-full pl-6 pr-12 py-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white focus:outline-none focus:border-brand-orange" min="0" step="50" placeholder="0" aria-label="Supplément en FCFA">' +
                '<span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-[12px] font-semibold">FCFA</span>' +
            '</div>' +
            '<button type="button" class="option-row-remove w-10 h-10 shrink-0 rounded-brand text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 inline-flex items-center justify-center transition-colors" aria-label="Retirer cette option">' +
                '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>' +
            '</button>';
        row.querySelector('.option-row-name').value = name || '';
        row.querySelector('.option-row-price').value = price ? String(price) : '';
        row.querySelector('.option-row-remove').addEventListener('click', function () {
            row.remove();
            if (!optionRows.querySelector('.option-row')) addOptionRow('', '');
        });
        optionRows.appendChild(row);
        return row;
    }

    function syncOptionGroupMode() {
        var multiple = document.querySelector('input[name="option_group_mode"]:checked')?.value === 'multiple';
        document.getElementById('option-group-max-wrapper')?.classList.toggle('hidden', !multiple);
    }

    document.querySelectorAll('input[name="option_group_mode"]').forEach(function (radio) {
        radio.addEventListener('change', syncOptionGroupMode);
    });

    var btnAddOptionRow = document.getElementById('btn-add-option-row');
    if (btnAddOptionRow) {
        btnAddOptionRow.addEventListener('click', function () {
            addOptionRow('', '')?.querySelector('.option-row-name').focus();
        });
    }

    function renderOptionGroupProducts(selectedIds) {
        var box = document.getElementById('option-group-products');
        if (!box) return;
        box.innerHTML = '';
        if (!optionGroupProducts.length) {
            box.innerHTML = '<p class="p-3 text-gray-500">Aucun plat pour le moment.</p>';
            return;
        }
        optionGroupProducts.forEach(function (product) {
            var label = document.createElement('label');
            label.className = 'flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-brand-dark/50';
            label.innerHTML = '<input type="checkbox" class="option-group-product rounded text-brand-orange focus:ring-brand-orange h-4 w-4 shrink-0">' +
                '<span class="text-gray-700 dark:text-gray-200 break-words"></span>';
            var checkbox = label.querySelector('input');
            checkbox.value = product.id;
            checkbox.checked = selectedIds.indexOf(product.id) !== -1;
            label.querySelector('span').textContent = product.name;
            box.appendChild(label);
        });
    }

    function openOptionGroupModal(group) {
        requireAuth(function () {
            showOptionGroupError('');
            var isEdit = Boolean(group && group.id);
            document.getElementById('option-group-title').textContent = isEdit ? 'Modifier le groupe d\'options' : 'Nouveau groupe d\'options';
            document.getElementById('option-group-id').value = isEdit ? group.id : '';
            document.getElementById('option-group-name').value = isEdit ? group.name : '';
            var max = isEdit ? group.maximum_selections : 1;
            var multiple = max > 1;
            document.querySelector('input[name="option_group_mode"][value="' + (multiple ? 'multiple' : 'single') + '"]').checked = true;
            document.getElementById('option-group-max').value = multiple ? max : 3;
            document.getElementById('option-group-required').checked = isEdit ? group.minimum_selections > 0 : false;
            document.getElementById('option-group-active').checked = isEdit ? group.is_active : true;
            syncOptionGroupMode();

            optionRows.innerHTML = '';
            var options = isEdit && group.options.length ? group.options : [{ name: '', price: '' }];
            options.forEach(function (opt) { addOptionRow(opt.name, opt.price); });

            renderOptionGroupProducts(isEdit ? group.product_ids : []);
            openModal('modal-option-group');
            document.getElementById('option-group-name').focus();
        });
    }

    document.querySelectorAll('.btn-open-create-option-group').forEach(function (btn) {
        btn.addEventListener('click', function () { openOptionGroupModal(null); });
    });

    document.querySelectorAll('.btn-edit-option-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = null;
            try { group = JSON.parse(this.getAttribute('data-group')); } catch (err) { group = null; }
            openOptionGroupModal(group);
        });
    });

    async function apiJson(method, url, body) {
        var res = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined
        });
        var data = await res.json().catch(function () { return {}; });
        if (!res.ok) {
            var message = data.message || 'Une erreur est survenue.';
            if (data.errors) message = Object.values(data.errors).flat().join(' ');
            var error = new Error(message);
            error.status = res.status;
            throw error;
        }
        return data;
    }

    var formOptionGroup = document.getElementById('form-option-group');
    if (formOptionGroup) {
        formOptionGroup.addEventListener('submit', async function (e) {
            e.preventDefault();
            showOptionGroupError('');

            var groupId = document.getElementById('option-group-id').value;
            var name = document.getElementById('option-group-name').value.trim();
            var multiple = document.querySelector('input[name="option_group_mode"]:checked')?.value === 'multiple';
            var required = document.getElementById('option-group-required').checked;
            var maximum = multiple ? parseInt(document.getElementById('option-group-max').value, 10) : 1;

            var options = [];
            optionRows.querySelectorAll('.option-row').forEach(function (row, index) {
                var optionName = row.querySelector('.option-row-name').value.trim();
                var price = parseInt(row.querySelector('.option-row-price').value, 10) || 0;
                if (optionName) {
                    options.push({ name: optionName, price_delta_minor: Math.max(0, price) * 100, position: index, is_active: true });
                }
            });

            if (!name) { showOptionGroupError('Donnez un nom au groupe, par exemple « Suppléments ».'); return; }
            if (!options.length) { showOptionGroupError('Ajoutez au moins une option, par exemple « Fromage ».'); return; }
            if (multiple && (!maximum || maximum < 1)) { showOptionGroupError('Indiquez le nombre de choix maximum (au moins 1).'); return; }

            var payload = {
                name: name,
                minimum_selections: required ? 1 : 0,
                maximum_selections: maximum,
                is_active: document.getElementById('option-group-active').checked,
                options: options
            };

            var submitBtn = document.getElementById('btn-submit-option-group');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement...';

            try {
                var base = '/api/v1/restaurants/' + restaurantId;
                var saved = await apiJson(groupId ? 'PUT' : 'POST', base + '/option-groups' + (groupId ? '/' + groupId : ''), payload);
                var savedId = Number((saved.data && saved.data.id) || groupId);

                // Association aux plats : on ajoute ou retire ce groupe uniquement sur les plats qui changent.
                var selected = [];
                document.querySelectorAll('.option-group-product:checked').forEach(function (cb) { selected.push(Number(cb.value)); });
                for (var i = 0; i < optionGroupProducts.length; i++) {
                    var product = optionGroupProducts[i];
                    var current = (product.option_group_ids || []).map(Number);
                    var has = current.indexOf(savedId) !== -1;
                    var wants = selected.indexOf(product.id) !== -1;
                    if (has === wants) continue;
                    var next = wants ? current.concat([savedId]) : current.filter(function (id) { return id !== savedId; });
                    await apiJson('PUT', base + '/products/' + product.id, { option_group_ids: next });
                }

                closeModal('modal-option-group');
                showToast(groupId ? 'Groupe « ' + name + ' » mis à jour.' : 'Groupe « ' + name + ' » créé.', 'success');
                setTimeout(function () { window.location.reload(); }, 700);
            } catch (err) {
                if (err.status === 401) {
                    closeModal('modal-option-group');
                    openModal('modal-owner-auth');
                    return;
                }
                showOptionGroupError(err.message || 'Erreur réseau : rien n\'a été enregistré.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Enregistrer';
            }
        });
    }

    document.querySelectorAll('.btn-delete-option-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name') || 'ce groupe';
            requireAuth(async function () {
                if (!confirm('Supprimer le groupe « ' + name + ' » ? Il ne sera plus proposé sur les plats.')) return;
                try {
                    await apiJson('DELETE', '/api/v1/restaurants/' + restaurantId + '/option-groups/' + id);
                    showToast('Groupe « ' + name + ' » supprimé.', 'success');
                    setTimeout(function () { window.location.reload(); }, 600);
                } catch (err) {
                    showToast(err.message || 'Impossible de supprimer ce groupe.', 'error');
                }
            });
        });
    });

    /* ==========================================================
     * 12 bis. COULEUR DES PAGES DE L'ÉTABLISSEMENT
     * ========================================================== */
    var brandColorCard = document.getElementById('brand-color-card');
    if (brandColorCard) {
        var savedBrandColor = brandColorCard.getAttribute('data-current-color');
        var defaultBrandColor = brandColorCard.getAttribute('data-default-color');
        var selectedBrandColor = savedBrandColor;
        var brandColorInput = document.getElementById('brand-color-custom');
        var brandColorValue = document.getElementById('brand-color-value');
        var brandColorAlert = document.getElementById('brand-color-alert');
        var btnSaveBrandColor = document.getElementById('btn-save-brand-color');

        // Même calcul que RestaurantBrandColor::contrastWithWhite côté serveur.
        function contrastWithWhite(hex) {
            var channels = [1, 3, 5].map(function (i) {
                var value = parseInt(hex.substr(i, 2), 16) / 255;
                return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
            });
            var luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            return 1.05 / (luminance + 0.05);
        }

        function showBrandAlert(message, isError) {
            if (!brandColorAlert) return;
            brandColorAlert.textContent = message;
            brandColorAlert.className = 'p-2.5 rounded text-xs ' + (isError
                ? 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300'
                : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300');
        }

        // Aperçu immédiat sur toute la page, avant l'enregistrement.
        function previewBrandColor(hex) {
            selectedBrandColor = hex.toUpperCase();
            var dark = 'color-mix(in srgb, ' + selectedBrandColor + ' 78%, black)';
            var light = 'color-mix(in srgb, ' + selectedBrandColor + ' 9%, white)';
            var root = document.documentElement.style;
            root.setProperty('--color-brand-orange', selectedBrandColor);
            root.setProperty('--color-brand-orange-dark', dark);
            root.setProperty('--color-brand-light', light);
            root.setProperty('--brand-orange', selectedBrandColor);
            root.setProperty('--brand-orange-dark', dark);
            root.setProperty('--brand-light', light);

            if (brandColorInput) brandColorInput.value = selectedBrandColor.toLowerCase();
            if (brandColorValue) brandColorValue.textContent = selectedBrandColor;
            brandColorCard.querySelectorAll('.brand-color-preset').forEach(function (preset) {
                var isSelected = preset.getAttribute('data-color') === selectedBrandColor;
                preset.classList.toggle('ring-brand-text', isSelected);
                preset.classList.toggle('dark:ring-white', isSelected);
                preset.classList.toggle('ring-transparent', !isSelected);
                preset.setAttribute('aria-checked', isSelected ? 'true' : 'false');
            });

            if (contrastWithWhite(selectedBrandColor) < 2.5) {
                showBrandAlert('Cette couleur est trop claire : le texte blanc des boutons ne serait plus lisible. Choisissez une couleur plus foncée.', true);
                if (btnSaveBrandColor) btnSaveBrandColor.disabled = true;
            } else {
                if (brandColorAlert) brandColorAlert.classList.add('hidden');
                if (btnSaveBrandColor) btnSaveBrandColor.disabled = false;
            }
        }

        brandColorCard.querySelectorAll('.brand-color-preset').forEach(function (preset) {
            preset.addEventListener('click', function () {
                previewBrandColor(this.getAttribute('data-color'));
            });
        });

        if (brandColorInput) {
            brandColorInput.addEventListener('input', function () {
                previewBrandColor(this.value);
            });
        }

        var btnResetBrandColor = document.getElementById('btn-reset-brand-color');
        if (btnResetBrandColor) {
            btnResetBrandColor.addEventListener('click', function () {
                previewBrandColor(defaultBrandColor);
            });
        }

        if (btnSaveBrandColor) {
            btnSaveBrandColor.addEventListener('click', function () {
                requireAuth(async function () {
                    btnSaveBrandColor.disabled = true;
                    try {
                        var res = await fetch('/api/v1/restaurants/' + restaurantId + '/configuration', {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ brand_color: selectedBrandColor })
                        });

                        if (res.status === 401) {
                            openModal('modal-owner-auth');
                            return;
                        }

                        if (!res.ok) {
                            var errData = await res.json().catch(function () { return {}; });
                            var message = errData.errors && errData.errors.brand_color ? errData.errors.brand_color[0] : (errData.message || 'Impossible d\'enregistrer la couleur.');
                            showBrandAlert(message, true);
                            return;
                        }

                        savedBrandColor = selectedBrandColor;
                        showBrandAlert('Couleur enregistrée : elle s\'applique maintenant à toutes les pages de votre établissement.', false);
                        showToast('Couleur des pages enregistrée.', 'success');
                    } catch (err) {
                        console.error('Erreur couleur:', err);
                        showBrandAlert('Erreur réseau : la couleur n\'a pas été enregistrée.', true);
                    } finally {
                        btnSaveBrandColor.disabled = false;
                    }
                });
            });
        }
    }

    /* ==========================================================
     * 13. MISES À JOUR EN DIRECT (commandes, statuts, tables)
     * ========================================================== */
    var liveUpdates = initRestaurantLiveUpdates({
        restaurantId: restaurantId,
        onRefreshed: function () {
            // Les lignes de commandes ont été remplacées : on réapplique la recherche et les filtres en cours.
            filterOrders();
        },
        onOrderStatusUpdated: function (data) {
            // La modale de détail affiche cette commande : on met à jour son statut et ses actions.
            if (openedOrderId && data.id && String(data.id) === openedOrderId && modalOrder && !modalOrder.classList.contains('hidden')) {
                loadOrderDetail(openedOrderId, true);
            }
        }
    });
});
