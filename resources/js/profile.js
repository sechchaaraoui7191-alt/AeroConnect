const form = document.querySelector('[data-profile-form]');
if (form) {
    const input = form.querySelector('#avatar');
    const preview = form.querySelector('[data-profile-preview]');
    const original = preview.innerHTML;
    const remove = form.querySelector('[data-remove-avatar]');
    let url;
    const clear = () => { if (url) URL.revokeObjectURL(url); url = null; };
    input.addEventListener('change', () => {
        clear(); input.setCustomValidity('');
        const file = input.files[0];
        if (!file) { preview.innerHTML = original; return; }
        if (file.size > 2*1024*1024 || !['image/jpeg','image/png','image/webp'].includes(file.type)) {
            input.setCustomValidity('Choisissez une photo JPG, PNG ou WebP de 2 Mo maximum.'); input.reportValidity(); return;
        }
        if (remove) remove.checked = false;
        const img = document.createElement('img'); img.className = 'user-avatar-image'; img.alt = 'Aperçu de votre photo';
        url = URL.createObjectURL(file); img.src = url; preview.replaceChildren(img);
    });
    remove?.addEventListener('change', () => { clear(); if (remove.checked) { input.value=''; input.setCustomValidity(''); preview.textContent = document.getElementById('profile-name').value.trim().charAt(0).toUpperCase(); } else preview.innerHTML=original; });
    window.addEventListener('pagehide', event => { if (!event.persisted) clear(); });
}
document.querySelectorAll('[data-password-toggle]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const reveal = input.type === 'password'; input.type = reveal ? 'text' : 'password';
    button.querySelector('[data-eye-open]').hidden = reveal;
    button.querySelector('[data-eye-closed]').hidden = !reveal;
    button.setAttribute('aria-pressed', String(reveal));
    button.setAttribute('aria-label', reveal ? 'Masquer ce mot de passe' : 'Afficher ce mot de passe');
}));
