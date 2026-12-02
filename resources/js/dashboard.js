const dashboard = document.querySelector('[data-dashboard]');

if (dashboard) {
    const payload = JSON.parse(document.getElementById('dashboard-data').textContent);
    const flights = new Map(payload.flights.map((flight) => [flight.id, flight]));
    const storageKey = `aeroconnect:favorites:${dashboard.dataset.userId}`;
    const feedback = document.getElementById('dashboard-feedback');
    let feedbackTimer;

    function loadFavorites() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (raw === null) return new Set(['ae102']);
            const stored = JSON.parse(raw);
            return new Set(Array.isArray(stored)
                ? stored.filter((id) => typeof id === 'string' && flights.has(id))
                : []);
        } catch {
            return new Set(['ae102']);
        }
    }

    let favorites = loadFavorites();

    function announce(message) {
        clearTimeout(feedbackTimer);
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.classList.add('is-visible');
        feedbackTimer = setTimeout(() => {
            feedback.hidden = true;
            feedback.classList.remove('is-visible');
        }, 3200);
    }

    function renderFavorites() {
        dashboard.querySelectorAll('[data-favorite]').forEach((button) => {
            const selected = favorites.has(button.dataset.favorite);
            const number = flights.get(button.dataset.favorite)?.number ?? '';
            button.classList.toggle('is-favorite', selected);
            button.setAttribute('aria-pressed', String(selected));
            button.setAttribute('aria-label', `${selected ? 'Retirer' : 'Ajouter'} le vol ${number} ${selected ? 'des' : 'aux'} favoris`);
            button.title = selected ? 'Retirer des favoris' : 'Ajouter aux favoris';
        });
    }

    dashboard.querySelectorAll('[data-favorite]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.dataset.favorite;
            if (!flights.has(id)) return;
            if (favorites.has(id)) favorites.delete(id);
            else favorites.add(id);
            let saved = true;
            try { localStorage.setItem(storageKey, JSON.stringify([...favorites])); }
            catch { saved = false; }
            renderFavorites();
            announce(saved
                ? `${flights.get(id).number} ${favorites.has(id) ? 'ajouté aux' : 'retiré des'} favoris.`
                : 'Favoris mis à jour pour cette page.');
        });
    });
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey || event.key === null) {
            favorites = loadFavorites();
            renderFavorites();
        }
    });
    renderFavorites();

    const rows = [...dashboard.querySelectorAll('[data-flight-row]')];
    const emptyRow = dashboard.querySelector('[data-empty-result]');
    const flightCount = dashboard.querySelector('[data-flight-count]');
    dashboard.querySelectorAll('[data-status-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            const status = button.dataset.statusFilter;
            let visible = 0;
            rows.forEach((row) => {
                row.hidden = status !== 'all' && row.dataset.status !== status;
                if (!row.hidden) visible++;
            });
            dashboard.querySelectorAll('[data-status-filter]').forEach((filter) => {
                filter.setAttribute('aria-pressed', String(filter === button));
            });
            emptyRow.hidden = visible > 0;
            emptyRow.firstElementChild.textContent = rows.length === 0
                ? 'Aucun vol d’exemple ne correspond à votre recherche.'
                : 'Aucun vol ne correspond à ce statut.';
            flightCount.textContent = `${visible} ${visible === 1 ? 'vol' : 'vols'}`;
        });
    });

    const origin = document.getElementById('flight-origin');
    const destination = document.getElementById('flight-destination');
    dashboard.querySelector('[data-swap-route]').addEventListener('click', () => {
        [origin.value, destination.value] = [destination.value, origin.value];
        announce('Départ et arrivée inversés.');
    });
    document.querySelector('[data-focus-search]').addEventListener('click', () => {
        origin.focus();
        document.getElementById('flight-search').scrollIntoView({ block: 'center' });
    });

    const menuButtons = [...document.querySelectorAll('[data-toggle-menu]')];
    function closeMenus() {
        menuButtons.forEach((button) => {
            document.getElementById(button.dataset.toggleMenu).hidden = true;
            button.setAttribute('aria-expanded', 'false');
        });
    }
    menuButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const menu = document.getElementById(button.dataset.toggleMenu);
            const wasOpen = !menu.hidden;
            closeMenus();
            if (!wasOpen) {
                menu.hidden = false;
                button.setAttribute('aria-expanded', 'true');
                button.querySelector('.db-unread-dot')?.remove();
            }
        });
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.db-menu-wrapper')) closeMenus();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const trigger = menuButtons.find((button) => button.getAttribute('aria-expanded') === 'true');
            closeMenus();
            trigger?.focus();
        }
    });

    function openDialog(dialog) {
        closeMenus();
        if (dialog && !dialog.open) dialog.showModal();
    }
    document.querySelectorAll('[data-open-dialog]').forEach((button) => {
        button.addEventListener('click', () => openDialog(document.getElementById(button.dataset.openDialog)));
    });
    document.querySelectorAll('.db-dialog').forEach((dialog) => {
        dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
    });

    document.querySelectorAll('[data-flight-details]').forEach((button) => {
        button.addEventListener('click', () => {
            const flight = flights.get(button.dataset.flightDetails);
            if (!flight) return;
            document.getElementById('flight-dialog-title').textContent = `Vol ${flight.number}`;
            const content = document.getElementById('flight-dialog-content');
            const route = document.createElement('p');
            route.className = 'db-detail-route';
            route.textContent = `${flight.origin} → ${flight.destination}`;
            const details = document.createElement('dl');
            details.className = 'db-detail-grid';
            const delay = flight.delay_minutes ? ` (+${flight.delay_minutes} min)` : '';
            for (const [label, value] of [
                ['Départ', flight.departure], ['Arrivée', flight.arrival],
                ['Terminal', flight.terminal], ['Porte', flight.gate],
                ['Embarquement', flight.boarding], ['Statut', flight.status_label + delay],
            ]) {
                const group = document.createElement('div');
                const term = document.createElement('dt');
                const description = document.createElement('dd');
                term.textContent = label;
                description.textContent = value;
                group.append(term, description);
                details.append(group);
            }
            const note = document.createElement('p');
            note.className = 'db-demo-note';
            note.textContent = 'Vol d’exemple pour la présentation.';
            content.replaceChildren(route, details, note);
            openDialog(document.getElementById('flight-dialog'));
        });
    });
}
