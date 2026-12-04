<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class DestinationPhotoService
{
    private const USER_AGENT = 'AeroConnect/1.0 (educational project; https://github.com/sechchaaraoui7191-alt/AeroConnect)';

    public function forCity(string $city): ?array
    {
        $photos = config('destination_photos.photos', []);
        $curated = is_array($photos) ? ($photos[$city] ?? null) : null;

        if (is_array($curated)) {
            return $curated;
        }

        $files = config('destination_photos.files', []);
        $configured = is_array($files) ? ($files[$city] ?? null) : null;
        $filename = is_string($configured) && trim($configured) !== '' ? trim($configured) : null;
        $key = 'destination-photo:v2:'.hash('sha256', $city.'|'.($filename ?? 'auto'));
        $cached = Cache::get($key);

        // Wrap null so an unavailable photo can also be cached briefly.
        if (is_array($cached) && array_key_exists('photo', $cached)) {
            return $cached['photo'];
        }

        $photo = $this->fetchPhoto($city, $filename);
        Cache::put($key, ['photo' => $photo], $photo === null ? now()->addMinutes(5) : now()->addDays(7));

        return $photo;
    }

    private function fetchPhoto(string $city, ?string $filename): ?array
    {
        $page = null;

        if ($filename === null) {
            $article = $this->query('https://fr.wikipedia.org/w/api.php', [
                'action' => 'query',
                'prop' => 'pageimages',
                'piprop' => 'name|thumbnail',
                'pithumbsize' => 960,
                'pilicense' => 'free',
                'titles' => $city,
                'redirects' => 1,
                'format' => 'json',
                'formatversion' => 2,
            ]);
            $page = data_get($article, 'query.pages.0');
            $filename = data_get($page, 'pageimage');
        }

        if (! is_string($filename) || trim($filename) === '') {
            return null;
        }

        $commons = $this->query('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query',
            'prop' => 'imageinfo',
            'titles' => 'File:'.$filename,
            'iiprop' => 'url|extmetadata|mime',
            'iiurlwidth' => 960,
            'iiextmetadatafilter' => 'Artist|Credit|Attribution|LicenseShortName|LicenseUrl|AttributionRequired',
            'format' => 'json',
            'formatversion' => 2,
        ]);
        $info = data_get($commons, 'query.pages.0.imageinfo.0');

        if (! is_array($info) || ! in_array($info['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $metadata = $info['extmetadata'] ?? [];
        $author = $this->text(data_get($metadata, 'Attribution.value'));

        if ($author === '') {
            $author = $this->text(data_get($metadata, 'Artist.value'));
            $credit = $this->text(data_get($metadata, 'Credit.value'));

            if ($credit !== '' && mb_strtolower($credit) !== mb_strtolower($author)) {
                $author = $author === '' ? $credit : $author.' — '.$credit;
            }
        }

        $license = $this->text(data_get($metadata, 'LicenseShortName.value'));

        if ($author === '' || ! $this->supportedLicense($license)) {
            return null;
        }

        $imageUrl = $this->safeUrl($info['thumburl'] ?? data_get($page, 'thumbnail.source'), [
            'upload.wikimedia.org', 'thumb.wikimedia.org',
        ]);
        $sourceUrl = $this->safeUrl($info['descriptionurl'] ?? null, ['commons.wikimedia.org']);
        $licenseValue = data_get($metadata, 'LicenseUrl.value');
        $licenseHost = is_string($licenseValue) ? parse_url($licenseValue, PHP_URL_HOST) : null;
        if (is_string($licenseValue) && str_starts_with($licenseValue, 'http://')
            && is_string($licenseHost) && strtolower($licenseHost) === 'creativecommons.org') {
            $licenseValue = 'https://'.substr($licenseValue, strlen('http://'));
        }
        $licenseUrl = $this->safeUrl($licenseValue, ['creativecommons.org']);

        if ($imageUrl === null || $sourceUrl === null || $licenseUrl === null) {
            return null;
        }

        return [
            'url' => $imageUrl,
            'alt' => 'Vue de '.$city,
            'author' => $author,
            'license' => $license,
            'license_url' => $licenseUrl,
            'source_url' => $sourceUrl,
        ];
    }

    private function query(string $endpoint, array $parameters): ?array
    {
        try {
            $response = Http::acceptJson()
                ->withUserAgent(self::USER_AGENT)
                ->connectTimeout(2)
                ->timeout(4)
                ->withoutRedirecting()
                ->get($endpoint, $parameters);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    private function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', strip_tags($decoded)) ?? '');
    }

    private function supportedLicense(string $license): bool
    {
        return preg_match('/\ACC[ -]+BY(?:[ -]+SA)?(?:[ -]+[0-9]+(?:\.[0-9]+)?)?\z/i', $license) === 1
            || preg_match('/\ACC0(?:[ -]+1\.0)?\z/i', $license) === 1
            || in_array(mb_strtolower($license), ['public domain', 'domaine public'], true);
    }

    private function safeUrl(mixed $value, array $hosts): ?string
    {
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($value);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }

        return $value;
    }
}
