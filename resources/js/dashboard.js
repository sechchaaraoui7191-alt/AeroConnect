import { initDestinationPhoto } from './destination-photo.js';

const dashboard = document.querySelector('[data-dashboard]');

if (dashboard) {
    const updateDestinationPhoto = initDestinationPhoto(dashboard);
    const payload = JSON.parse(document.getElementById('dashboard-data').textContent);
    const flights = new Map(payload.flights.map((flight) => [flight.id, flight]));
    const storageKey = 'aeroconnect:favorites:' + dashboard.dataset.userId;
    const feedback = document.getElementById('dashboard-feedback');
    const form = document.getElementById('flight-search');
    const searchFeedback = dashboard.querySelector('[data-search-feedback]');
    const signIn = dashboard.querySelector('[data-search-signin]');
    const submit = dashboard.querySelector('[data-search-submit]');
    const submitLabel = dashboard.querySelector('[data-search-label]');
    const workspace = dashboard.querySelector('[data-flight-workspace]');
    const card = dashboard.querySelector('[data-flip-card]');
    const front = dashboard.querySelector('[data-results-face]');
    const back = dashboard.querySelector('[data-details-face]');
    const resultsBody = dashboard.querySelector('[data-results-body]');
    const emptyRow = dashboard.querySelector('[data-empty-result]');
    const flightCount = dashboard.querySelector('[data-flight-count]');
    const rowTemplate = document.getElementById('flight-row-template');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let resultFlights = payload.results;
    let resultDate = payload.date;
    let isDemo = payload.demo;
    let statusFilter = 'all';
    let selectedTrigger = null;
    let requestVersion = 0;
    let requestController;
    let feedbackTimer;
    let flipTimer;
    let entranceTimer;
    let isLoading = false;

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

    function loadFavorites() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (raw === null) return new Set(['ae102']);
            const stored = JSON.parse(raw);
            return new Set(Array.isArray(stored)
                ? stored.filter((id) => typeof id === 'string' && id.length > 0)
                : []);
        } catch {
            return new Set(['ae102']);
        }
    }

    let favorites = loadFavorites();

    function renderFavorites() {
        dashboard.querySelectorAll('[data-favorite]').forEach((button) => {
            const selected = favorites.has(button.dataset.favorite);
            const number = flights.get(button.dataset.favorite)?.number ?? '';
            button.classList.toggle('is-favorite', selected);
            button.setAttribute('aria-pressed', String(selected));
            button.setAttribute('aria-label', (selected ? 'Retirer' : 'Ajouter') + ' le vol ' + number + (selected ? ' des' : ' aux') + ' favoris');
            button.title = selected ? 'Retirer des favoris' : 'Ajouter aux favoris';
        });
    }

    // Delegation keeps favorites and selection working after a new result table is rendered.
    dashboard.addEventListener('click', (event) => {
        const favorite = event.target.closest('[data-favorite]');
        if (favorite) {
            const id = favorite.dataset.favorite;
            if (!flights.has(id)) return;
            if (favorites.has(id)) favorites.delete(id);
            else favorites.add(id);
            let saved = true;
            try { localStorage.setItem(storageKey, JSON.stringify([...favorites])); }
            catch { saved = false; }
            renderFavorites();
            announce(saved
                ? flights.get(id).number + (favorites.has(id) ? ' ajouté aux' : ' retiré des') + ' favoris.'
                : 'Favoris mis à jour pour cette page.');
            return;
        }

        const choice = event.target.closest('[data-select-flight]');
        if (!choice || isLoading || card.classList.contains('is-flipping')) return;
        const flight = resultFlights.find((item) => item.id === choice.dataset.selectFlight);
        if (!flight) return;
        selectedTrigger = choice;
        showSelectedFlight(flight);
        flipTo('details', dashboard.querySelector('[data-selected-heading]'));
    });

    window.addEventListener('storage', (event) => {
        if (event.key === storageKey || event.key === null) {
            favorites = loadFavorites();
            renderFavorites();
        }
    });
    renderFavorites();

    function updateCardHeight() {
        if (workspace.hidden) return;
        const face = card.dataset.side === 'details' ? back : front;
        const height = Math.ceil(face.offsetHeight);
        if (height > 0 && card.style.height !== height + 'px') card.style.height = height + 'px';
    }

    function enhanceCard() {
        updateCardHeight();
        card.classList.add('is-enhanced');
        updateCardHeight();
    }

    function setActiveFace(side) {
        const details = side === 'details';
        front.inert = details;
        back.inert = !details;
        front.setAttribute('aria-hidden', String(details));
        back.setAttribute('aria-hidden', String(!details));
        card.dataset.side = side;
    }

    function finishFlip() {
        clearTimeout(flipTimer);
        card.classList.remove('is-flipping');
        updateCardHeight();
    }

    function flipTo(side, focusTarget) {
        clearTimeout(flipTimer);
        if (!reducedMotion.matches && card.dataset.side !== side) card.classList.add('is-flipping');
        else card.classList.remove('is-flipping');
        setActiveFace(side);
        updateCardHeight();
        focusTarget?.focus({ preventScroll: true });
        // The fallback also handles interrupted transitions and hidden browser tabs.
        if (card.classList.contains('is-flipping')) flipTimer = setTimeout(finishFlip, 720);
    }

    card.addEventListener('transitionend', (event) => {
        if (event.target === card && event.propertyName === 'transform') finishFlip();
    });

    dashboard.querySelector('[data-return-results]').addEventListener('click', () => {
        if (card.classList.contains('is-flipping')) return;
        const target = selectedTrigger?.isConnected && !selectedTrigger.closest('[hidden]')
            ? selectedTrigger : document.getElementById('departures-heading');
        flipTo('results', target);
    });

    if (!workspace.hidden) enhanceCard();
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(updateCardHeight);
        observer.observe(front);
        observer.observe(back);
    }
    window.addEventListener('resize', updateCardHeight);

    function applyStatusFilter() {
        let visible = 0;
        const rows = [...resultsBody.querySelectorAll('[data-flight-row]')];
        rows.forEach((row) => {
            row.hidden = statusFilter !== 'all' && row.dataset.status !== statusFilter;
            if (!row.hidden) visible++;
        });
        dashboard.querySelectorAll('[data-status-filter]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.statusFilter === statusFilter));
        });
        emptyRow.hidden = visible > 0;
        emptyRow.firstElementChild.textContent = rows.length === 0
            ? 'Aucun vol trouvé pour cette recherche. Essayez une autre destination ou une autre date.'
            : 'Aucun vol ne correspond à ce statut.';
        flightCount.textContent = visible + (visible === 1 ? ' vol' : ' vols');
        updateCardHeight();
    }

    dashboard.querySelectorAll('[data-status-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            statusFilter = button.dataset.statusFilter;
            applyStatusFilter();
        });
    });

    function statusText(flight) {
        return flight.status === 'delayed' && Number(flight.delay_minutes) > 0
            ? 'Retard +' + flight.delay_minutes + ' min' : flight.status_label;
    }

    function renderResults() {
        const rows = resultFlights.map((flight) => {
            flights.set(flight.id, flight);
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            row.dataset.flightId = flight.id;
            row.dataset.status = flight.status;
            for (const [cell, value] of Object.entries({
                number: flight.number, destination: flight.destination, departure: flight.departure,
                gate: flight.gate ?? 'Non renseignée', status: statusText(flight),
            })) row.querySelector('[data-cell="' + cell + '"]').textContent = value;
            row.querySelector('[data-cell="departure"]').setAttribute('datetime', flight.departure);
            row.querySelectorAll('[data-select-flight]').forEach((button) => {
                button.dataset.selectFlight = flight.id;
                button.setAttribute('aria-label', 'Choisir le vol ' + flight.number);
                const suffix = button.querySelector('.db-sr-only');
                if (suffix) suffix.textContent = ' le vol ' + flight.number;
            });
            row.querySelector('[data-favorite]').dataset.favorite = flight.id;
            return row;
        });
        resultsBody.replaceChildren(...rows, emptyRow);
        statusFilter = 'all';
        applyStatusFilter();
        renderFavorites();
    }

    function dateText(value) {
        if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return '';
        const date = new Date(value + 'T12:00:00');
        return Number.isNaN(date.getTime()) ? value
            : new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    }

    // Optional catalogue fields: integer duration_minutes, numeric price in currency units, and currency code.
    function durationText(flight) {
        const minutes = flight.duration_minutes;
        if (!Number.isInteger(minutes) || minutes < 0) return 'Non renseignée';
        const hours = Math.floor(minutes / 60);
        const remainder = Math.round(minutes % 60);
        return hours > 0 ? hours + ' h' + (remainder ? ' ' + remainder + ' min' : '') : remainder + ' min';
    }

    function priceText(flight) {
        if (typeof flight.price !== 'number' || !Number.isFinite(flight.price)
            || flight.price < 0 || !/^[A-Z]{3}$/.test(flight.currency ?? '')) return 'Non renseigné';
        try {
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: flight.currency }).format(flight.price);
        } catch { return 'Non renseigné'; }
    }

    function showSelectedFlight(flight) {
        updateDestinationPhoto(flight.destination);
        dashboard.querySelector('[data-selected-number]').textContent = flight.number;
        dashboard.querySelector('[data-selected-date]').textContent = dateText(resultDate);
        dashboard.querySelector('[data-selected-route]').textContent = flight.origin + ' → ' + flight.destination;
        const groups = [
            ['Ville de départ', flight.origin], ['Ville d’arrivée', flight.destination],
            ['Heure de départ', flight.departure], ['Heure d’arrivée', flight.arrival],
            ['Durée du vol', durationText(flight)], ['Prix du billet', priceText(flight)],
            ['Terminal', flight.terminal ?? 'Non renseigné'], ['Porte', flight.gate ?? 'Non renseignée'],
            ['Embarquement', flight.boarding ?? 'Non renseigné'], ['Statut', statusText(flight)],
        ].map(([label, value]) => {
            const group = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = label;
            description.textContent = value;
            group.append(term, description);
            return group;
        });
        dashboard.querySelector('[data-selected-details]').replaceChildren(...groups);
        const note = dashboard.querySelector('[data-selected-note]');
        note.hidden = !isDemo;
        note.textContent = 'Vol d’exemple pour la présentation.';
    }

    function searchMessage(message, error = false, needsSignIn = false) {
        searchFeedback.textContent = message;
        searchFeedback.hidden = false;
        searchFeedback.classList.toggle('db-search-error', error);
        searchFeedback.setAttribute('role', error ? 'alert' : 'status');
        signIn.hidden = !needsSignIn;
    }

    function setLoading(loading) {
        isLoading = loading;
        form.setAttribute('aria-busy', String(loading));
        workspace.setAttribute('aria-busy', String(loading));
        submit.disabled = loading;
        submitLabel.textContent = loading ? 'Recherche en cours…' : 'Rechercher';
    }

    function revealResults() {
        clearTimeout(flipTimer);
        clearTimeout(entranceTimer);
        selectedTrigger = null;
        card.classList.remove('is-flipping');
        card.classList.add('is-resetting');
        setActiveFace('results');
        workspace.hidden = false;
        enhanceCard();
        workspace.classList.remove('is-entering');
        requestAnimationFrame(() => {
            card.classList.remove('is-resetting');
            if (!reducedMotion.matches) {
                workspace.classList.add('is-entering');
                entranceTimer = setTimeout(() => workspace.classList.remove('is-entering'), 440);
            }
        });
        document.getElementById('departures-heading').focus({ preventScroll: true });
        workspace.scrollIntoView({ block: 'start', behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    }

    function validFlight(flight) {
        return flight && typeof flight === 'object'
            && ['id', 'number', 'origin', 'destination', 'departure', 'arrival', 'status', 'status_label']
                .every((key) => typeof flight[key] === 'string' && flight[key].length > 0);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const version = ++requestVersion;
        requestController?.abort();
        const controller = new AbortController();
        requestController = controller;
        const requestTimeout = setTimeout(() => controller.abort(), 20000);
        const url = new URL(form.action, window.location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        setLoading(true);
        searchMessage('Recherche des vols en cours…');

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin', signal: controller.signal, cache: 'no-store',
            });
            if (version !== requestVersion) return;
            const redirectedToLogin = response.redirected && new URL(response.url, window.location.href).pathname
                === new URL(dashboard.dataset.loginUrl, window.location.href).pathname;
            if (response.status === 401 || response.status === 419 || redirectedToLogin) {
                searchMessage('Votre session a expiré. Reconnectez-vous pour rechercher un vol.', true, true);
                return;
            }
            if (response.status === 403) {
                searchMessage('Vous n’avez pas accès à cette recherche.', true);
                return;
            }
            if (!(response.headers.get('content-type') ?? '').includes('application/json')) throw new Error('Invalid response');
            const data = await response.json();
            if (version !== requestVersion) return;
            if (response.status === 422) {
                const message = Object.values(data.errors ?? {}).flat().find((item) => typeof item === 'string');
                searchMessage(message ?? 'Vérifiez les critères de votre recherche.', true);
                return;
            }
            if (!response.ok || !Array.isArray(data.flights) || !data.flights.every(validFlight)
                || typeof data.date !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(data.date)) throw new Error('Invalid results');
            resultFlights = data.flights;
            resultDate = data.date;
            isDemo = data.demo === true;
            renderResults();
            revealResults();
            const total = resultFlights.length;
            searchMessage(total === 0 ? 'Aucun vol trouvé pour cette recherche.'
                : total + (total === 1 ? ' vol trouvé.' : ' vols trouvés.'));
            window.history.replaceState(null, '', url);
        } catch (error) {
            if (version !== requestVersion) return;
            searchMessage(error.name === 'AbortError'
                ? 'La recherche prend trop de temps. Réessayez dans un instant.'
                : 'Impossible de charger les vols. Vérifiez votre connexion puis réessayez.', true);
        } finally {
            clearTimeout(requestTimeout);
            if (version === requestVersion) setLoading(false);
        }
    });

    const origin = document.getElementById('flight-origin');
    const destination = document.getElementById('flight-destination');
    destination.addEventListener('change', () => updateDestinationPhoto(destination.value));
    updateDestinationPhoto(destination.value);
    dashboard.querySelector('[data-swap-route]')?.addEventListener('click', () => {
        [origin.value, destination.value] = [destination.value, origin.value];
        updateDestinationPhoto(destination.value);
        announce('Départ et arrivée inversés.');
    });
    // Optional so removing the navbar search icon cannot interrupt the dashboard script.
    document.querySelector('[data-focus-search]')?.addEventListener('click', () => {
        origin.focus();
        form.scrollIntoView({ block: 'center' });
    });
    document.querySelector('[data-show-search]')?.addEventListener('click', () => origin.focus());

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
        dialog.querySelector('[data-close-dialog]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
    });
}
