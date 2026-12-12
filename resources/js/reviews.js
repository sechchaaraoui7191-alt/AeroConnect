import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '../css/reviews.css';
import '../css/reviews-map.css';

const root = document.querySelector('[data-reviews]');
if (root) {
    const el = root.querySelector('#review-map');
    const status = root.querySelector('[data-search-status]');
    const results = root.querySelector('[data-search-results]');
    const content = root.querySelector('[data-review-content]');
    const panel = root.querySelector('[data-destination-panel]');
    const scroll = root.querySelector('[data-panel-scroll]');
    const queryInput = root.querySelector('#destination-query');
    let selectedPlace = JSON.parse(root.querySelector('[data-selected-place]').textContent);
    let previewUrls = [];
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const map = L.map(el, { scrollWheelZoom: true, worldCopyJump: true, zoomControl: false, zoomSnap: .5 }).setView([25, 10], 2.5);
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    const header = document.querySelector('.db-header');
    const resizeMap = () => {
        document.body.style.setProperty('--rv-header-height', `${header.getBoundingClientRect().height}px`);
        map.invalidateSize({pan: false});
    };
    if (window.ResizeObserver) new ResizeObserver(resizeMap).observe(header);
    else window.addEventListener('resize', resizeMap);
    resizeMap();
    const attribution = document.createElement('a');
    attribution.href = 'https://www.openstreetmap.org/copyright'; attribution.textContent = el.dataset.attribution;
    const tiles = L.tileLayer(el.dataset.tiles, { maxZoom: 18, minZoom: 2, attribution: attribution.outerHTML }).addTo(map);
    tiles.on('tileerror', () => { root.querySelector('[data-map-status]').textContent = 'Le fond de carte ne se charge pas. La recherche et les avis restent disponibles.'; });
    let selected = null, requestNumber = 0, searchController = null;
    const clearPreviews = () => { previewUrls.forEach(url => URL.revokeObjectURL(url)); previewUrls = []; };
    const showTab = (name, focus = false) => {
        panel.hidden = false; root.classList.add('rv-panel-open');
        root.querySelectorAll('[data-review-section]').forEach(section => { section.hidden = section.dataset.reviewSection !== name; });
        root.querySelectorAll('[data-review-tab]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.reviewTab === name)));
        scroll.scrollTo({top: 0, behavior: 'auto'});
        if (focus) (name === 'compose' ? content.querySelector('#review-body') : content.querySelector('#reviews-title'))?.focus({preventScroll: true});
    };
    const closePanel = () => {
        ++requestNumber; searchController?.abort();
        panel.hidden = true; root.classList.remove('rv-panel-open'); el.focus({preventScroll: true});
    };
    const focusPlace = place => {
        if (!place) return;
        const coords = [Number(place.latitude), Number(place.longitude)];
        const zoom = place.kind === 'country' ? 5 : 11;
        const offset = window.innerWidth <= 800 ? [0, map.getSize().y * .23] : [panel.getBoundingClientRect().width / 2 + 20, 0];
        const center = map.unproject(map.project(coords, zoom).add(offset), zoom);
        map.flyTo(center, zoom, { animate: !motion.matches, duration: 1 });
        if (selected) selected.remove();
        selected = L.circleMarker(coords, { radius: 12, color: '#0057ff', fillColor: '#0057ff', fillOpacity: .15 }).addTo(map);
    };
    async function selectDestination(params, keepResults = false) {
        searchController?.abort();
        const current = ++requestNumber;
        status.textContent = 'Chargement des expériences…';
        const url = new URL(root.dataset.indexUrl); Object.entries(params).forEach(([k,v]) => url.searchParams.set(k,v));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error;
            const data = await response.json();
            if (current !== requestNumber) return;
            clearPreviews(); content.innerHTML = data.html; selectedPlace = data.place;
            showTab('experiences'); focusPlace(data.place);
            queryInput.value = data.place?.name || '';
            if (!keepResults) results.hidden = true;
            history.replaceState(null, '', url); status.textContent = '';
        } catch { if (current === requestNumber) status.textContent = 'Impossible de charger ces avis. Réessayez.'; }
    }
    async function search(params) {
        const current = ++requestNumber;
        searchController?.abort(); searchController = new AbortController();
        status.textContent = 'Recherche de votre destination…'; results.replaceChildren(); results.hidden = false;
        try {
            const url = new URL(root.dataset.searchUrl); Object.entries(params).forEach(([k,v]) => url.searchParams.set(k,v));
            const response = await fetch(url, { signal: searchController.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error;
            const data = await response.json();
            if (current !== requestNumber) return;
            if (!data.places.length) { status.textContent = params.lat !== undefined ? 'Aucune ville à proximité. Rapprochez-vous d’une ville sur la carte ou recherchez son nom.' : 'Aucun lieu trouvé. Essayez un nom plus précis.'; return; }
            if (params.lat !== undefined) { await selectDestination({place: data.places[0].token}); return; }
            for (const place of data.places) {
                const item = document.createElement('li'); const button = document.createElement('button'); button.type = 'button';
                button.textContent = place.name;
                const country = document.createElement('small'); country.textContent = place.country || 'Destination'; button.append(country);
                button.addEventListener('click', () => selectDestination({ place: place.token })); item.append(button); results.append(item);
            }
            await selectDestination({ place: data.places[0].token }, data.places.length > 1);
        } catch (error) { if (error.name !== 'AbortError' && current === requestNumber) status.textContent = 'La recherche géographique est indisponible. Réessayez dans un instant.'; }
    }
    root.querySelector('[data-place-search]').addEventListener('submit', event => {
        event.preventDefault(); const q = new FormData(event.currentTarget).get('q').trim(); if (q.length >= 2) search({q});
    });
    map.on('click', event => search({lat: event.latlng.lat, lon: event.latlng.wrap().lng}));
    for (const place of JSON.parse(root.querySelector('[data-review-markers]').textContent)) {
        const icon = L.divIcon({ className: 'rv-pin', html: `<span>${Number(place.average).toFixed(1)} ★</span>`, iconSize: [67,34], iconAnchor: [33,17] });
        const marker = L.marker([place.lat, place.lon], { icon, title: `${place.name} : ${place.average}/5, ${place.count} avis`, keyboard: true }).addTo(map);
        const label = document.createElement('span'); label.textContent = `${place.name} · ${place.count} avis`;
        marker.bindTooltip(label, {className: 'rv-place-tooltip'}); marker.on('click', () => selectDestination({destination: place.id}));
    }
    root.addEventListener('click', event => {
        const tab = event.target.closest('[data-review-tab]');
        if (tab) showTab(tab.dataset.reviewTab, true);
        if (event.target.closest('[data-close-reviews]')) closePanel();
        if (event.target.closest('[data-share-experience]')) {
            if (selectedPlace) showTab('compose', true);
            else { status.textContent = 'Choisissez d’abord une ville sur la carte ou recherchez sa destination.'; queryInput.focus(); }
        }
    });
    root.querySelector('[data-world-view]').addEventListener('click', () => {
        ++requestNumber; searchController?.abort(); closePanel(); selectedPlace = null;
        selected?.remove(); selected = null; queryInput.value = ''; results.hidden = true; status.textContent = '';
        history.replaceState(null, '', root.dataset.indexUrl);
        map.flyTo([25,10], 2.5, {animate: !motion.matches, duration: 1});
    });
    if (!panel.hidden) showTab(root.dataset.formErrors === 'true' ? 'compose' : 'experiences');
    focusPlace(selectedPlace);
    root.addEventListener('change', event => {
        if (event.target.id !== 'review-images') return;
        const files = [...event.target.files];
        event.target.setCustomValidity(files.length > 5 ? 'Choisissez 5 photos au maximum.' : files.some(f => f.size > 5*1024*1024) ? 'Chaque photo doit faire 5 Mo au maximum.' : '');
        event.target.reportValidity();
        clearPreviews();
        const preview = root.querySelector('[data-upload-preview]'); preview.replaceChildren();
        if (event.target.validity.valid) files.forEach(file => {
            const img = document.createElement('img'); img.alt = file.name;
            const url = URL.createObjectURL(file); previewUrls.push(url); img.src = url; preview.append(img);
        });
    });
    const photoDialog = root.querySelector('[data-review-photo-dialog]');
    let photoLinks = [], photoIndex = 0;
    const showPhoto = index => {
        photoIndex = index;
        const image = photoDialog.querySelector('img'); image.src = photoLinks[index].href; image.alt = photoLinks[index].querySelector('img').alt;
        photoDialog.querySelector('[data-photo-position]').textContent = `${index+1} / ${photoLinks.length}`;
        photoDialog.querySelector('[data-photo-prev]').disabled = index === 0;
        photoDialog.querySelector('[data-photo-next]').disabled = index === photoLinks.length - 1;
    };
    root.addEventListener('click', event => {
        const link = event.target.closest('.rv-photos a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault(); photoLinks = [...link.parentElement.querySelectorAll('a')];
        showPhoto(photoLinks.indexOf(link)); photoDialog.showModal();
    });
    photoDialog.querySelector('[data-close-photo]').addEventListener('click', () => photoDialog.close());
    photoDialog.querySelector('[data-photo-prev]').addEventListener('click', () => { if (photoIndex > 0) showPhoto(photoIndex-1); });
    photoDialog.querySelector('[data-photo-next]').addEventListener('click', () => { if (photoIndex+1 < photoLinks.length) showPhoto(photoIndex+1); });
    photoDialog.addEventListener('click', event => { if (event.target === photoDialog) photoDialog.close(); });
    document.addEventListener('keydown', event => {
        if (photoDialog.open) {
            if (event.key === 'ArrowLeft' && photoIndex > 0) { event.preventDefault(); showPhoto(photoIndex-1); }
            if (event.key === 'ArrowRight' && photoIndex+1 < photoLinks.length) { event.preventDefault(); showPhoto(photoIndex+1); }
        } else if (event.key === 'Escape' && !panel.hidden) closePanel();
    });
    window.addEventListener('pagehide', event => { if (!event.persisted) clearPreviews(); });
}
