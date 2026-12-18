const form = document.getElementById('password-recovery-form');
if (form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const message = document.getElementById('password-recovery-message');
        if (button.disabled) return;
        button.disabled = true;
        message.textContent = 'En cours…';
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const data = await response.json();
            message.textContent = Object.values(data.errors || {}).flat().join(' ') || data.message || 'Impossible de traiter la demande.';
            if (response.ok && form.dataset.reset === 'true') {
                form.querySelectorAll('input[type="password"], input[data-password-field]').forEach(input => { input.value = ''; });
                button.hidden = true;
                document.getElementById('password-recovery-login').focus();
            }
        } catch {
            message.textContent = 'Impossible de traiter la demande. Vérifiez votre connexion et réessayez.';
        } finally {
            button.disabled = false;
        }
    });
}
