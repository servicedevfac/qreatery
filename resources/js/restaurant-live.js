/**
 * Qreatery — Mises à jour en direct de l'espace gérant.
 *
 * Même mécanisme que le suivi client : WebSocket Reverb (canal privé du restaurant)
 * et, si la connexion tombe, interrogation régulière du serveur en secours.
 *
 * Les zones marquées `data-live-region="nom"` sont rechargées depuis le serveur
 * à chaque nouvelle commande ou changement de statut, sans recharger la page.
 */
import { createRealtimeClient } from './realtime.js';

const REFRESH_DEBOUNCE_MS = 300;
const FALLBACK_POLLING_MS = 5000;

export function initRestaurantLiveUpdates(options = {}) {
    const restaurantId = options.restaurantId;
    const onRefreshed = typeof options.onRefreshed === 'function' ? options.onRefreshed : () => {};
    const onOrderStatusUpdated = typeof options.onOrderStatusUpdated === 'function' ? options.onOrderStatusUpdated : () => {};

    if (!restaurantId || !document.querySelector('[data-live-region]')) {
        return null;
    }

    let refreshTimer = null;
    let isRefreshing = false;
    let hasPendingRefresh = false;
    let pollingInterval = null;

    async function refresh() {
        if (isRefreshing) {
            hasPendingRefresh = true;
            return;
        }
        isRefreshing = true;

        try {
            const res = await fetch(window.location.href, {
                headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            // Session expirée ou redirection vers la connexion : on ne remplace rien.
            if (!res.ok || res.redirected) {
                return;
            }

            const html = await res.text();
            const freshDocument = new DOMParser().parseFromString(html, 'text/html');
            let hasChanged = false;

            document.querySelectorAll('[data-live-region]').forEach((region) => {
                const name = region.getAttribute('data-live-region');
                const freshRegion = freshDocument.querySelector(`[data-live-region="${CSS.escape(name)}"]`);
                if (freshRegion && freshRegion.innerHTML !== region.innerHTML) {
                    region.innerHTML = freshRegion.innerHTML;
                    hasChanged = true;
                }
            });

            if (hasChanged) {
                onRefreshed();
            }
        } catch (e) {
            console.warn('[Live] Actualisation impossible :', e);
        } finally {
            isRefreshing = false;
            if (hasPendingRefresh) {
                hasPendingRefresh = false;
                scheduleRefresh();
            }
        }
    }

    function scheduleRefresh() {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(refresh, REFRESH_DEBOUNCE_MS);
    }

    function startPolling() {
        if (pollingInterval) return;
        pollingInterval = setInterval(() => {
            if (!document.hidden) {
                refresh();
            }
        }, FALLBACK_POLLING_MS);
    }

    function stopPolling() {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }

    const realtimeClient = createRealtimeClient({
        onDegraded(isDegraded) {
            if (isDegraded) {
                startPolling();
            } else {
                stopPolling();
            }
        },
        onReconnect() {
            // Rattrape ce qui a pu changer pendant la coupure.
            scheduleRefresh();
        },
    });

    realtimeClient.subscribe(`private-restaurants.${restaurantId}`, {
        'orders.created': scheduleRefresh,
        'orders.status.updated': (data) => {
            scheduleRefresh();
            onOrderStatusUpdated(data || {});
        },
        'assistance.requested': scheduleRefresh,
        'tables.released': scheduleRefresh,
    });

    // Onglet resté en arrière-plan : on se remet à jour dès qu'il redevient visible.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            scheduleRefresh();
        }
    });

    return {
        refresh: scheduleRefresh,
        disconnect() {
            stopPolling();
            clearTimeout(refreshTimer);
            realtimeClient.disconnect();
        },
    };
}
