const menu = document.querySelector('[data-notifications]');
if (menu) {
    let pending = false;
    const refresh = async () => {
        if (pending || document.hidden) return;
        pending = true;
        try {
            const response = await fetch(menu.dataset.feedUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const data = await response.json();
            const count = menu.querySelector('[data-unread-count]');
            count.textContent = data.unread > 99 ? '99+' : data.unread;
            count.hidden = !data.unread;
        } catch {                                                               }
        finally { pending = false; }
    };
    setInterval(refresh, 30000);
}
