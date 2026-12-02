<?php
// Source officielle : chaîne YouTube Laurent Baffie, Linktree en secours.
// Aucun paramètre ne permet de choisir une URL distante.
ini_set('display_errors', '0');
const COLO_CHANNEL = 'UCHn3jAtbRJYKljdWbch9UMw';
const COLO_LINKTREE = 'https://linktr.ee/laurentbaffieofficiel';
const COLO_TTL = 900;
const COLO_RETRY = 120;

function colo_path($suffix) {
    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR .
        'recs-coloscopie-' . hash('sha256', __DIR__) . '-' . $suffix;
}
function colo_save($path, $contents) {
    $tmp = @tempnam(dirname($path), 'recs-colo-');
    if ($tmp === false) return;
    if (@file_put_contents($tmp, $contents, LOCK_EX) !== false) {
        @chmod($tmp, 0600);
        if (@rename($tmp, $path)) return;
    }
    @unlink($tmp);
}
function colo_get($url, $limit = 2097152) {
    // Durées limitées et vérification TLS par défaut, sans redirections.
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'RECS-Coloscopie/1.0',
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $limit) {
                if (strlen($body) + strlen($chunk) > $limit) return 0;
                $body .= $chunk;
                return strlen($chunk);
            }
        ]);
        $ok = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $ok && $status === 200 ? $body : null;
    }
    $ctx = stream_context_create(['http' => [
        'timeout' => 5, 'follow_location' => 0, 'max_redirects' => 0,
        'user_agent' => 'RECS-Coloscopie/1.0'
    ]]);
    $body = @file_get_contents($url, false, $ctx, 0, $limit + 1);
    return is_string($body) && strlen($body) <= $limit ? $body : null;
}
function colo_valid($e) {
    return is_array($e) && isset($e['videoId'], $e['title']) &&
        is_string($e['videoId']) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $e['videoId']) &&
        is_string($e['title']) && strlen($e['title']) <= 300 &&
        preg_match('/^Coloscopie\s+avec\s+\S/iu', $e['title']) &&
        !preg_match('/(?:#shorts\b|\b(?:extrait|best.of|teaser|bande.annonce)\b)/iu', $e['title']);
}
function colo_date($e) {
    $t = isset($e['published']) && is_string($e['published']) ? strtotime($e['published']) : false;
    return $t === false ? 0 : $t;
}
function colo_seed() {
    $data = json_decode((string)@file_get_contents(__DIR__ . '/coloscopie.json'), true);
    return colo_valid($data) ? $data : null;
}
function colo_feed($raw) {
    if (!$raw || !function_exists('simplexml_load_string')) return null;
    $xml = @simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    if (!$xml) return null;
    $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');
    $best = null;
    foreach ($xml->xpath('/a:feed/a:entry') ?: [] as $entry) {
        $atom = $entry->children('http://www.w3.org/2005/Atom');
        $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
        if ((string)$yt->channelId !== COLO_CHANNEL) continue;
        $candidate = ['videoId' => (string)$yt->videoId, 'title' => trim((string)$atom->title),
            'published' => (string)$atom->published];
        $date = colo_date($candidate);
        if (!colo_valid($candidate) || !$date || $date > time()) continue;
        if (!$best || $date > colo_date($best)) $best = $candidate;
    }
    return $best;
}
function colo_linktree($raw) {
    if (!$raw || !class_exists('DOMDocument')) return null;
    $doc = new DOMDocument();
    if (!@$doc->loadHTML('<?xml encoding="UTF-8">' . $raw, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return null;
    foreach ($doc->getElementsByTagName('a') as $a) {
        $title = trim(preg_replace('/\s+/u', ' ', $a->textContent) ?? '');
        // Les liens Linktree peuvent aussi contenir un libellé de plateforme.
        $title = trim(preg_split('/(?:\s+YouTube\b|\s*·\s*Playlist\b|\s+Coloscopie avec\s+)/iu', $title, 2)[0]);
        $url = parse_url($a->getAttribute('href'));
        if (!is_array($url) || ($url['scheme'] ?? '') !== 'https') continue;
        $host = strtolower($url['host'] ?? '');
        $id = '';
        if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com'], true) && ($url['path'] ?? '') === '/watch') {
            parse_str($url['query'] ?? '', $query);
            $id = $query['v'] ?? '';
        } elseif ($host === 'youtu.be') {
            $id = ltrim($url['path'] ?? '', '/');
        }
        $candidate = ['videoId' => $id, 'title' => $title, 'published' => null];
        if (colo_valid($candidate)) return $candidate;
    }
    return null;
}
function colo_latest() {
    $path = colo_path('episode.json');
    $cache = json_decode((string)@file_get_contents($path), true);
    $last = colo_valid($cache['episode'] ?? null) ? $cache['episode'] : colo_seed();
    $checked = (int)($cache['checked'] ?? 0);
    if ($last && time() - $checked < COLO_TTL && $checked > 0) return $last;
    // Le verrou évite les rafales de requêtes en cas de visites simultanées.
    $lock = @fopen(colo_path('lock'), 'c');
    if ($lock && !@flock($lock, LOCK_EX | LOCK_NB)) {
        @fclose($lock);
        return $last;
    }
    try {
        $cache = json_decode((string)@file_get_contents($path), true);
        if (colo_valid($cache['episode'] ?? null)) $last = $cache['episode'];
        $checked = (int)($cache['checked'] ?? 0);
        $attempt = (int)($cache['attempt'] ?? 0);
        if ($last && (($checked > 0 && time() - $checked < COLO_TTL) ||
            ($attempt > 0 && time() - $attempt < COLO_RETRY))) return $last;
        $found = colo_feed(colo_get('https://www.youtube.com/feeds/videos.xml?channel_id=' . COLO_CHANNEL));
        // RSS limité aux dernières publications : conserver un épisode déjà connu
        // s'il est plus récent. Linktree couvre également l'absence de flux.
        $floor = colo_date($last);
        if ($found && $last && $found['videoId'] !== $last['videoId'] &&
            ($floor ? colo_date($found) < $floor : colo_date($found) < $checked)) $found = null;
        if (!$found) {
            $found = colo_linktree(colo_get(COLO_LINKTREE));
            if ($found && $last && $found['videoId'] === $last['videoId']) {
                $found['published'] = $last['published'] ?? null;
            }
        }
        if ($found) {
            $last = $found;
            $checked = time();
        }
        if ($last) colo_save($path, json_encode(['episode' => $last, 'checked' => $checked, 'attempt' => time()], JSON_UNESCAPED_UNICODE));
        return $last;
    } finally {
        if ($lock) { @flock($lock, LOCK_UN); @fclose($lock); }
    }
}
function colo_image($id) {
    if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) return null;
    $seed = colo_seed();
    if (!$seed || $id !== $seed['videoId']) {
        $latest = colo_latest();
        if (!$latest || $id !== $latest['videoId']) return null;
    }
    $path = colo_path('thumb-' . $id . '.jpg');
    $cached = @file_get_contents($path);
    if ($cached !== false && substr($cached, 0, 2) === "\xFF\xD8") return $cached;
    foreach (['maxresdefault', 'hqdefault'] as $variant) {
        $bytes = colo_get('https://i.ytimg.com/vi/' . $id . '/' . $variant . '.jpg', 1048576);
        if (!$bytes || substr($bytes, 0, 2) !== "\xFF\xD8") continue;
        $size = @getimagesizefromstring($bytes);
        if (!$size || $size[0] < 320 || $size[2] !== IMAGETYPE_JPEG) continue;
        colo_save($path, $bytes);
        return $bytes;
    }
    return null;
}
if (isset($_GET['image'])) {
    $image = colo_image($_GET['image']);
    if ($image === null) {
        http_response_code(404);
        header('Cache-Control: no-store');
        exit;
    }
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400');
    echo $image;
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
$episode = colo_latest();
if (!$episode) http_response_code(503);
echo json_encode($episode, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
