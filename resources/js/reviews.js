import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '../css/reviews.css';

const root = document.querySelector('[data-reviews]');
if (root) {
    const el = root.querySelector('#review-map');
    const status = root.querySelector('[data-search-status]');
    const results = root.querySelector('[data-search-results]');
    const content = root.querySelector('[data-review-content]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true }).setView([24, 8], 2);
    const attribution = document.createElement('a');
    attribution.href = 'https://www.openstreetmap.org/copyright'; attribution.textContent = el.dataset.attribution;
    const tiles = L.tileLayer(el.dataset.tiles, { maxZoom: 18, minZoom: 2, attribution: attribution.outerHTML }).addTo(map);
    tiles.on('tileerror', () => { root.querySelector('[data-map-status]').textContent = 'Le fond de carte ne se charge pas. La recherche et les avis restent disponibles.'; });
    let selected = null, requestNumber = 0, searchController = null;
    const focusPlace = place => {
        if (!place) return;
        const coords = [Number(place.latitude), Number(place.longitude)];
        map.flyTo(coords, place.kind === 'country' ? 5 : 11, { animate: !motion.matches, duration: 1 });
        if (selected) selected.remove();
        selected = L.circleMarker(coords, { radius: 12, color: '#0057ff', fillColor: '#0057ff', fillOpacity: .15 }).addTo(map);
    };
    async function selectDestination(params) {
        searchController?.abort();
        const current = ++requestNumber;
        status.textContent = 'Chargement des expériences…';
        const url = new URL(root.dataset.indexUrl); Object.entries(params).forEach(([k,v]) => url.searchParams.set(k,v));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error;
            const data = await response.json();
            if (current !== requestNumber) return;
            content.innerHTML = data.html;
            focusPlace(data.place); history.replaceState(null, '', url); status.textContent = '';
        } catch { if (current === requestNumber) status.textContent = 'Impossible de charger ces avis. Réessayez.'; }
    }
    async function search(params) {
        const current = ++requestNumber;
        searchController?.abort(); searchController = new AbortController();
        status.textContent = 'Recherche de votre destination…'; results.replaceChildren();
        try {
            const url = new URL(root.dataset.searchUrl); Object.entries(params).forEach(([k,v]) => url.searchParams.set(k,v));
            const response = await fetch(url, { signal: searchController.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error;
            const data = await response.json();
            if (current !== requestNumber) return;
            if (!data.places.length) { status.textContent = 'Aucun lieu trouvé. Essayez un nom plus précis ou une autre zone.'; return; }
            for (const place of data.places) {
                const item = document.createElement('li'); const button = document.createElement('button'); button.type = 'button';
                button.textContent = place.name;
                const country = document.createElement('small'); country.textContent = place.country || 'Destination'; button.append(country);
                button.addEventListener('click', () => selectDestination({ place: place.token })); item.append(button); results.append(item);
            }
            await selectDestination({ place: data.places[0].token });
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
    focusPlace(JSON.parse(root.querySelector('[data-selected-place]').textContent));
    root.addEventListener('change', event => {
        if (event.target.id !== 'review-images') return;
        const files = [...event.target.files];
        event.target.setCustomValidity(files.length > 5 ? 'Choisissez 5 photos au maximum.' : files.some(f => f.size > 5*1024*1024) ? 'Chaque photo doit faire 5 Mo au maximum.' : '');
        event.target.reportValidity();
    });
}
