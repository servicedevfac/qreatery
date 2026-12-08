const nextSteps = {
    pending: ['accepted', 'Accepter'],
    accepted: ['preparing', 'Commencer la préparation'],
    preparing: ['ready', 'Marquer prête'],
    ready: ['served', 'Marquer servie'],
    served: ['completed', 'Terminer'],
};

export function allowedOrderStatuses(restaurantId) {
    return window.QreateryOrderActions?.[restaurantId] || [];
}

export function renderOrderStep(order, restaurantId) {
    const step = nextSteps[order.preparation_status];
    if (!step || !allowedOrderStatuses(restaurantId).includes(step[0])) return '';
    return `<button type="button" class="btn-advance-order order-step-alarm rounded-brand px-3 py-2 text-xs font-bold disabled:cursor-wait" data-id="${Number(order.id)}" data-status="${step[0]}">${step[1]}</button>`;
}

const pendingOrders = new Set();

export async function advanceOrder(button, restaurantId, csrfToken) {
    const orderId = button.dataset.id;
    const key = `${restaurantId}:${orderId}`;
    if (pendingOrders.has(key)) return false;
    pendingOrders.add(key);
    const originalText = button.textContent;
    button.disabled = true;
    button.textContent = 'En cours…';
    try {
        const response = await fetch(`/api/v1/restaurants/${restaurantId}/orders/${orderId}/status`, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ status: button.dataset.status }),
        });
        const payload = await response.json();
        if (!response.ok) {
            throw new Error(payload.errors?.status?.[0] || payload.message || 'Impossible de changer le statut.');
        }
        const replacement = document.createElement('template');
        replacement.innerHTML = renderOrderStep(payload.data, restaurantId);
        button.replaceWith(replacement.content);
        return true;
    } finally {
        pendingOrders.delete(key);
        button.disabled = false;
        button.textContent = originalText;
    }
}
