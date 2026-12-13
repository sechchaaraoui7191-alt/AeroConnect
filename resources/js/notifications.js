const menu = document.querySelector('[data-notifications]');
if (menu) {
    let pending = false;
    const refresh = async () => {
        if (pending || document.hidden) return;
        pending = true;
        try {
            const response = await fetch(menu.dataset.feedUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const data = await response.json();
            const count = menu.querySelector('[data-unread-count]');
            count.textContent = data.unread > 99 ? '99+' : data.unread;
            count.hidden = !data.unread;
            const list = menu.querySelector('[data-notification-items]');
            // Avoid replacing a focused notification while it is being opened.
            if (!list.contains(document.activeElement)) list.innerHTML = data.html;
        } catch { /* Keep the existing notifications available when offline. */ }
        finally { pending = false; }
    };
    menu.addEventListener('toggle', () => { if (menu.open) refresh(); });
    document.addEventListener('click', (event) => { if (!menu.contains(event.target)) menu.open = false; });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
    });
    setInterval(refresh, 30000);
}
