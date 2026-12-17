// Bouton œil des champs mot de passe du back-office (composant x-admin.password-input).
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');
    if (!button) {
        return;
    }

    event.preventDefault();
    const field = button.closest('[data-password-field]');
    const input = field?.querySelector('input');
    if (!input) {
        return;
    }

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', show ? 'true' : 'false');
    button.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    button.querySelector('[data-eye-open]')?.toggleAttribute('hidden', show);
    button.querySelector('[data-eye-closed]')?.toggleAttribute('hidden', !show);
});

// Remet les champs en masqué avant l'envoi, pour que le navigateur ne mémorise pas le mot de passe en clair.
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll?.('[data-password-field] input[type="text"]').forEach((input) => {
        input.type = 'password';
    });
});
