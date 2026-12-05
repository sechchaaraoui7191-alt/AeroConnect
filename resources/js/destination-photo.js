export function initDestinationPhoto(dashboard) {
    const figure = dashboard.querySelector('[data-destination-photo]');
    if (!figure) return () => {};

    const image = figure.querySelector('[data-photo-image]');
    const placeholder = figure.querySelector('[data-photo-placeholder]');
    const caption = figure.querySelector('[data-photo-caption]');
    const credit = figure.querySelector('[data-photo-credit]');
    const source = figure.querySelector('[data-photo-source]');
    const license = figure.querySelector('[data-photo-license]');
    const cache = new Map();
    let version = 0;
    let controller;
    let timer;
    let pendingImage;

    function allowedUrl(value, hosts) {
        if (typeof value !== 'string') return false;
        try {
            const url = new URL(value);
            return url.protocol === 'https:' && !url.username && !url.password && hosts.includes(url.hostname);
        } catch { return false; }
    }

    function validPhoto(photo) {
        return photo && typeof photo === 'object'
            && ['alt', 'author', 'license'].every((key) => typeof photo[key] === 'string' && photo[key].trim())
            && allowedUrl(photo.url, ['upload.wikimedia.org', 'thumb.wikimedia.org'])
            && allowedUrl(photo.source_url, ['commons.wikimedia.org'])
            && allowedUrl(photo.license_url, ['creativecommons.org', 'www.creativecommons.org', 'commons.wikimedia.org'])
            && Number.isInteger(photo.width) && photo.width >= 1600
            && Number.isInteger(photo.height) && photo.height >= 900;
    }

    function finish() {
        clearTimeout(timer);
        figure.setAttribute('aria-busy', 'false');
        figure.classList.remove('is-loading');
    }

    function unavailable(city, message) {
        image.onerror = null;
        image.hidden = true;
        image.removeAttribute('src');
        credit.hidden = true;
        credit.open = false;
        placeholder.hidden = false;
        placeholder.textContent = message ?? 'Photo indisponible pour ' + city + '.';
        finish();
    }

    return async function updateDestinationPhoto(value) {
        const city = typeof value === 'string' ? value.trim() : '';
        const current = ++version;
        controller?.abort();
        clearTimeout(timer);
        if (pendingImage) {
            pendingImage.onload = null;
            pendingImage.onerror = null;
            pendingImage.removeAttribute('src');
            pendingImage = null;
        }
        image.onerror = null;
        image.hidden = true;
        image.removeAttribute('src');
        credit.hidden = true;
        credit.open = false;
        placeholder.hidden = false;
        caption.textContent = city ? 'À découvrir · ' + city : 'Votre prochaine destination';
        if (!city) {
            unavailable('', 'Choisissez une destination pour découvrir sa photo.');
            return;
        }

        placeholder.textContent = 'Chargement de la photo de ' + city + '…';
        figure.setAttribute('aria-busy', 'true');
        figure.classList.add('is-loading');
        const request = new AbortController();
        controller = request;
        timer = setTimeout(() => {
            if (current !== version) return;
            version++;
            request.abort();
            if (pendingImage) {
                pendingImage.onload = null;
                pendingImage.onerror = null;
                pendingImage.removeAttribute('src');
                pendingImage = null;
            }
            unavailable(city);
        }, 25000);

        try {
            let photo;
            const cached = cache.get(city);
            if (cached && cached.expiresAt > Date.now()) {
                photo = cached.photo;
            } else {
                const url = new URL(figure.dataset.photoEndpoint, window.location.href);
                url.searchParams.set('destination', city);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' }, credentials: 'same-origin',
                    signal: request.signal, cache: 'no-store',
                });
                if (current !== version) return;
                if (!response.ok || response.redirected
                    || !(response.headers.get('content-type') ?? '').includes('application/json')) throw new Error('Photo unavailable');
                const data = await response.json();
                if (current !== version) return;
                if (data.city !== city || (data.photo !== null && !validPhoto(data.photo))) throw new Error('Invalid photo');
                photo = data.photo;
                cache.set(city, { photo, expiresAt: Date.now() + (photo ? 3600000 : 60000) });
            }
            if (current !== version) return;
            if (!photo) {
                unavailable(city);
                return;
            }

            const preview = new Image();
            preview.referrerPolicy = 'no-referrer';
            pendingImage = preview;
            preview.onload = () => {
                if (current !== version) return;
                image.onerror = () => {
                    if (current === version) unavailable(city);
                };
                image.src = photo.url;
                image.alt = photo.alt;
                image.hidden = false;
                placeholder.hidden = true;
                source.href = photo.source_url;
                const author = photo.author.replace(/(?:https?:\/\/|www\.)\S+/gi, '').trim();
                source.textContent = 'Photo : ' + author;
                license.href = photo.license_url;
                license.textContent = photo.license.replace(/(?:https?:\/\/|www\.)\S+/gi, '').trim();
                credit.hidden = false;
                pendingImage = null;
                finish();
            };
            preview.onerror = () => {
                if (current !== version) return;
                cache.delete(city);
                pendingImage = null;
                unavailable(city);
            };
            preview.src = photo.url;
        } catch {
            if (current === version) unavailable(city);
        }
    };
}
