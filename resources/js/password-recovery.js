const form = document.getElementById('password-recovery-form');
if (form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const message = document.getElementById('password-recovery-message');
        if (button.disabled) return;
        button.disabled = true;
        message.className = 'text-sm text-center text-gray-600 dark:text-gray-400';
        message.textContent = 'En cours…';
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const data = await response.json();
            message.className = response.ok
                ? 'text-sm text-center font-semibold text-emerald-700 dark:text-emerald-400'
                : 'text-sm text-center font-semibold text-red-600 dark:text-red-400';
            const passwordErrors = data.errors?.password || [];
            message.textContent = passwordErrors.length
                ? (passwordErrors.some(error => /confirm/i.test(error))
                    ? 'Les mots de passe ne correspondent pas.'
                    : '8 caractères minimum : majuscule, minuscule et chiffre.')
                : (Object.values(data.errors || {}).flat().join(' ') || data.message || 'Impossible de traiter la demande.');
            if (response.ok && form.dataset.reset === 'true') {
                form.querySelectorAll('input[type="password"], input[data-password-field]').forEach(input => { input.value = ''; });
                button.hidden = true;
                document.getElementById('password-recovery-login').focus();
            }
        } catch {
            message.className = 'text-sm text-center font-semibold text-red-600 dark:text-red-400';
            message.textContent = 'Impossible de traiter la demande. Vérifiez votre connexion et réessayez.';
        } finally {
            button.disabled = false;
        }
    });
}
