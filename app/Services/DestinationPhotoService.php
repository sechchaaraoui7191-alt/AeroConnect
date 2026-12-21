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
        $city = trim(preg_replace('/\s+/u', ' ', $city) ?? '');
        if ($city === '' || mb_strlen($city) > 120) {
            return null;
        }

                                                                         
        $key = 'destination-photo:auto-v4:'.hash('sha256', mb_strtolower($city));
        $cached = Cache::get($key);
        if (is_array($cached) && array_key_exists('photo', $cached)) {
            return $cached['photo'];
        }

        $photo = $this->discover($city);
        Cache::put($key, ['photo' => $photo], $photo === null ? now()->addMinutes(5) : now()->addDays(7));

        return $photo;
    }

    private function discover(string $city): ?array
    {
        $article = $this->query('https://fr.wikipedia.org/w/api.php', [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2,
            'prop' => 'pageprops|coordinates|langlinks', 'ppprop' => 'wikibase_item|disambiguation',
            'lllang' => 'en',
            'coprimary' => 'primary', 'colimit' => 1, 'redirects' => 1, 'titles' => $city,
        ]);
        $page = data_get($article, 'query.pages.0');
        if (! is_array($page) || isset($page['missing'])
            || (is_array($page['pageprops'] ?? null) && array_key_exists('disambiguation', $page['pageprops']))) {
            return null;
        }

        $coordinates = $page['coordinates'][0] ?? [];
        $latitude = $coordinates['lat'] ?? null;
        $longitude = $coordinates['lon'] ?? null;
        $item = data_get($page, 'pageprops.wikibase_item');
        $entity = is_string($item) && preg_match('/\AQ[1-9][0-9]*\z/', $item) === 1 ? $item : null;
        $names = array_filter([$city, $page['title'] ?? null, data_get($page, 'langlinks.0.title')], 'is_string');
        $filters = ' filetype:bitmap filemime:image/jpeg filew:>1599 fileh:>899'
            .' -intitle:montage -intitle:collage -intitle:flag -intitle:map'
            .' -intitle:night -intitle:sunset -intitle:painting -intitle:interior';

        if (is_numeric($latitude) && is_numeric($longitude)
            && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180) {
            $nearby = 'nearcoord:12km,'.(float) $latitude.','.(float) $longitude;
            $identity = $entity !== null ? 'haswbstatement:P180='.$entity.' ' : '';
            $first = $this->search($identity.$nearby.$filters, $city, $names);
                                                                                    
            $title = str_replace(['"', '|'], ' ', (string) ($page['title'] ?? $city));
            $second = $this->search('"'.$title.'" '.$nearby.$filters, $city, $names, true);
            $best = ($second !== null && ($first === null || $second['score'] > $first['score'])) ? $second : $first;
            return $best['photo'] ?? null;
        }

                                                                                     
        if ($entity !== null) {
            return $this->search('haswbstatement:P180='.$entity.$filters, $city, $names)['photo'] ?? null;
        }

        return null;
    }

    private function search(string $search, string $city, array $names, bool $requireName = false): ?array
    {
        $response = $this->query('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2,
            'generator' => 'search', 'gsrsearch' => $search, 'gsrnamespace' => 6,
            'gsrlimit' => 50, 'prop' => 'imageinfo',
            'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1600,
            'iiextmetadatafilter' => 'Artist|Credit|Attribution|LicenseShortName|LicenseUrl|ImageDescription|Assessments|DateTimeOriginal|Categories',
        ]);

        $best = null;
        $bestScore = -INF;
        $pages = data_get($response, 'query.pages');
        if (! is_array($pages)) return null;
        foreach ($pages as $page) {
            if (! is_array($page)) continue;
            $info = data_get($page, 'imageinfo.0');
            if (! is_array($info)) {
                continue;
            }
            $title = (string) ($page['title'] ?? '');
            if ($requireName && ! $this->mentionsCity($title, $info, $names)) continue;
            $score = $this->score($title, $info, $names);
            if ($score === null || $score <= $bestScore) {
                continue;
            }
            $photo = $this->photo($info, $city);
            if ($photo !== null) {
                $best = $photo;
                $bestScore = $score;
            }
        }

        return $best === null ? null : ['photo' => $best, 'score' => $bestScore];
    }

    private function score(string $title, array $info, array $names): ?float
    {
        $width = (int) ($info['width'] ?? 0);
        $height = (int) ($info['height'] ?? 0);
        if (($info['mime'] ?? '') !== 'image/jpeg' || $width < 1600 || $height < 900) {
            return null;
        }
        $ratio = $width / $height;
        if ($ratio < 1.3 || $ratio > 2.5) {
            return null;
        }

        $metadata = $info['extmetadata'] ?? [];
        $categories = $this->text(data_get($metadata, 'Categories.value'));
        if (preg_match('/flowers|botanical|plants|insects|skeletons|portraits|paintings|drawings|historical maps|coins|medals|fossils|livestock|sheep|cattle/iu', $categories)) return null;
        $description = $this->text(data_get($metadata, 'ImageDescription.value'));
        $name = mb_strtolower($title);
        $subject = $name.' '.mb_strtolower(mb_substr($description, 0, 300));
        if (preg_match('/\b(montage|collage|mosaic|map|maps|flag|flags|coat.of.arms|painting|drawing|engraving|lithograph|daguerreotype|portrait|skull|skeleton|specimen|telescope|ceiling|salon|interior|interieur|night|sunset|sunrise|sepia|noir.et.blanc|black.and.white)\b/iu', $subject)
            || preg_match('/\b(plan de|carte de|gravure|peinture|intérieur|plafond|cargo|container ship|navire|ship|boat|tanner|at work|cake|flower|fleur|botanical|macro|football|president|inauguration|statue|sculpture|detail|détail|sheep|shepherd|livestock|cattle|goat|camel)\b/iu', $subject)
            || preg_match('/\b(1[0-8][0-9]{2}|19[0-4][0-9])\b/', $name)) {
            return null;
        }
        if (! preg_match('/\b(panorama|skyline|cityscape|landscape|city|ville|town|building|tour|tower|mosque|mosquée|cathedral|cathédrale|basilica|basilique|palais|palace|palacio|bridge|pont|port|coast|castle|château|church|river|rivière|urban|avenue|waterfront|park|parc|square|place|plaza|street|rue|boulevard|quai|island|islet|île)\b|مسجد|مدينة|橋|寺/iu', $subject)
            && ! $this->mentionsCity($title, $info, $names)) {
            return null;
        }

        $date = $this->text(data_get($metadata, 'DateTimeOriginal.value'));
        if (preg_match('/(?:T| )([0-2][0-9]):[0-5][0-9]/', $date, $time)
            && ((int) $time[1] >= 20 || (int) $time[1] < 7)) {
            return null;
        }
                                                                          
        if (preg_match('/\b20[0-9]{2}[-_][0-9]{2}[-_][0-9]{2}[ _](2[0-3]|0[0-6])[-_:][0-9]{2}/', $name)) {
            return null;
        }

        $score = 20 - abs($ratio - 1.8) * 12;
        $score += min(15, ($width * $height) / 1_000_000);
        $quality = mb_strtolower($this->text(data_get($metadata, 'Assessments.value')));
        if (str_contains($quality, 'quality')) $score += 12;
        if (str_contains($quality, 'featured')) $score += 12;
        if (preg_match('/\b(panorama|skyline|cityscape|waterfront|landscape|aerial)\b/iu', $name)) $score += 60;
        if (preg_match('/memorial|genocide|cemetery|close.up|macro/iu', $subject)) $score -= 50;
        if (preg_match('/\b(tower|mosque|cathedral|basilica|basilique|palais|palace|palacio|bridge|port|coast|castle|château)\b/iu', $subject)) $score += 12;
        if (preg_match('/\b(sunny|sunlight|daylight|blue sky|ciel bleu|ensoleillé)\b/iu', $subject)) $score += 8;

        return $score;
    }

    private function photo(array $info, string $city): ?array
    {
        $metadata = $info['extmetadata'] ?? [];
        $author = $this->visibleText(data_get($metadata, 'Artist.value'));
        if ($author === '') $author = $this->visibleText(data_get($metadata, 'Attribution.value'));
        $license = $this->visibleText(data_get($metadata, 'LicenseShortName.value'));
        if ($author === '' || ! $this->supportedLicense($license)) {
            return null;
        }

        $image = $this->safeUrl($info['thumburl'] ?? $info['url'] ?? null, ['upload.wikimedia.org', 'thumb.wikimedia.org']);
        $source = $this->safeUrl($info['descriptionurl'] ?? null, ['commons.wikimedia.org']);
        $licenseValue = data_get($metadata, 'LicenseUrl.value');
        if (is_string($licenseValue) && str_starts_with($licenseValue, 'http://')) {
            $host = strtolower((string) parse_url($licenseValue, PHP_URL_HOST));
            if (in_array($host, ['creativecommons.org', 'www.creativecommons.org', 'commons.wikimedia.org'], true)) {
                $licenseValue = 'https://'.substr($licenseValue, 7);
            }
        }
        $licenseUrl = $this->safeUrl($licenseValue, ['creativecommons.org', 'www.creativecommons.org', 'commons.wikimedia.org']);
        if ($image === null || $source === null || $licenseUrl === null) {
            return null;
        }

        return [
            'url' => $image, 'alt' => 'Vue de '.$city, 'author' => $author,
            'license' => $license, 'license_url' => $licenseUrl, 'source_url' => $source,
            'width' => (int) $info['width'], 'height' => (int) $info['height'],
        ];
    }

    private function query(string $endpoint, array $parameters): ?array
    {
        try {
            $response = Http::acceptJson()->withUserAgent(self::USER_AGENT)
                ->connectTimeout(2)->timeout(6)->withoutRedirecting()->get($endpoint, $parameters);
        } catch (ConnectionException) {
            return null;
        }
        if (! $response->successful()) return null;
        $data = $response->json();

        return is_array($data) && ! isset($data['error']) ? $data : null;
    }

    private function text(mixed $value): string
    {
        if (! is_string($value)) return '';
        return trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
    }

    private function visibleText(mixed $value): string
    {
        return trim(preg_replace('~(?:https?://|www\.)\S+|[\w.+-]+@[\w.-]+\.[a-z]{2,}~iu', '', $this->text($value)) ?? '');
    }

    private function mentionsCity(string $title, array $info, array $names): bool
    {
        $text = mb_strtolower(str_replace('_', ' ', $title).' '.mb_substr($this->text(data_get($info, 'extmetadata.ImageDescription.value')), 0, 150));
        foreach ($names as $name) {
            if (mb_strlen($name) >= 3 && str_contains($text, mb_strtolower($name))) return true;
        }
        return false;
    }

    private function supportedLicense(string $license): bool
    {
        return preg_match('/\ACC[ -]+BY(?:[ -]+SA)?(?:[ -]+[0-9]+(?:\.[0-9]+)?)?(?:[ -]+[a-z]{2,3})?\z/i', $license) === 1
            || preg_match('/\ACC0(?:[ -]+1\.0)?\z/i', $license) === 1
            || in_array(mb_strtolower($license), ['public domain', 'domaine public'], true);
    }

    private function safeUrl(mixed $value, array $hosts): ?string
    {
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) return null;
        $parts = parse_url($value);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)) return null;

        return $value;
    }
}
