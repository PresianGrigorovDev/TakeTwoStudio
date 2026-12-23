<?php

namespace App\Support\Seo;

use DOMDocument;
use DOMXPath;
use PDO;

final class StageAudit
{
    public const HOST = 'lara.taketwostudio1603.com';
    public const LIVE = 'taketwostudio1603.com';

    public static function site(): string
    {
        return basename(dirname(__DIR__, 3)) === 'public_html' ? self::LIVE : self::HOST;
    }

    public const PATHS = [
        '/', '/weddings', '/proms', '/baptism', '/commercial', '/family', '/portrait',
        '/automotive', '/architectural', '/events', '/ceni', '/za-nas', '/kontakti',
        '/abiturientski-bal-varna', '/blog', '/robots.txt', '/sitemap.xml', '/llms.txt', '/llms-full.txt',
    ];

    private PDO $db;

    public function __construct(private string $dir)
    {
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create audit directory');
        }
        $this->db = new PDO('sqlite:'.$dir.'/history.sqlite');
        $this->db->exec('PRAGMA busy_timeout=3000');
        $this->db->exec('CREATE TABLE IF NOT EXISTS reports (id INTEGER PRIMARY KEY, created INTEGER, payload TEXT)');
    }

    public function history(): array
    {
        $rows = $this->db->query('SELECT created,payload FROM reports ORDER BY id DESC LIMIT 30');
        $history = [];
        foreach ($rows as $row) {
            $history[] = ['time' => (int) $row['created'], 'items' => json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR)];
        }
        return $history;
    }

    public function run(bool $daily = false, bool $extended = false): bool
    {
        $lock = fopen($this->dir.'/audit.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return false;
        }
        try {
            $last = (int) $this->db->query('SELECT MAX(created) FROM reports')->fetchColumn();
            if (time() - $last < ($daily ? 82800 : 300)) {
                return false;
            }
            $items = [];
            $seen = [];
            foreach ($this->responses($extended) as $path => $row) {
                foreach (['title' => 'заглавие', 'description' => 'описание'] as $field => $label) {
                    if (empty($row[$field])) continue;
                    $value = $row[$field];
                    if (isset($seen[$field][$value])) {
                        $row['issues'][] = 'Напиши уникално '.$label.'. Повтаря се с '.$seen[$field][$value];
                    } else {
                        $seen[$field][$value] = $path;
                    }
                }
                $items[$path] = $row;
            }
            $this->db->prepare('INSERT INTO reports(created,payload) VALUES (?,?)')
                ->execute([time(), json_encode($items, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
            $this->db->exec('DELETE FROM reports WHERE id NOT IN (SELECT id FROM reports ORDER BY id DESC LIMIT 180)');
            return true;
        } finally {
            fclose($lock);
        }
    }

    // Two simultaneous requests keep the audit light on shared hosting.
    public static function mappedPaths(string $body): array
    {
        $map = new DOMDocument();
        if (!@$map->loadXML($body, LIBXML_NONET)) return [];
        $out = [];
        foreach ($map->getElementsByTagName('loc') as $loc) {
            $url = trim($loc->textContent);
            $base = 'https://'.self::site();
            if (!str_starts_with($url, $base.'/')) continue;
            $path = rawurldecode(substr($url, strlen($base)));
            if (!preg_match('~^/(?:booking|svatbi/[\\p{L}\\p{N}_-]+|blog/(?:category/)?[\\p{L}\\p{N}_-]+)$~uD', $path)) continue;
            $out[] = implode('/',array_map('rawurlencode',explode('/',$path)));
        }
        return array_unique($out);
    }

    private function responses(bool $extended): \Generator
    {
        $queue = self::PATHS;
        $maps = ['/sitemap-pages.xml','/sitemap-blog.xml'];
        if ($extended) $queue = array_merge($maps, $queue, ['/sitemap-images.xml']);
        $extra = [];
        while ($queue) {
            $paths = array_splice($queue, 0, 2);
            $multi = curl_multi_init();
            $handles = [];
            foreach ($paths as $path) {
                $ch = curl_init('https://'.self::site().$path);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 15, CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => 'TakeTwoStageAudit/1.0',
                ]);
                $handles[$path] = $ch;
                curl_multi_add_handle($multi, $ch);
            }
            do {
                $state = curl_multi_exec($multi, $active);
                if ($active && curl_multi_select($multi, 1.0) === -1) usleep(10000);
            } while ($active && $state === CURLM_OK);
            foreach ($handles as $path => $ch) {
                $response = (string) curl_multi_getcontent($ch);
                $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                $code = curl_errno($ch) ? 0 : curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_multi_remove_handle($multi, $ch);
                if ($code === 0 || in_array($code, [502, 503, 504], true)) {
                    usleep(300000);
                    $response = (string) curl_exec($ch);
                    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                    $code = curl_errno($ch) ? 0 : curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                }
                if ($extended && $code === 200 && in_array($path, $maps, true)) {
                    $new = array_diff(self::mappedPaths(substr($response, $size)), $extra);
                    $extra = array_merge($extra, $new);
                    array_push($queue, ...$new);
                }
                yield $path => self::inspect($path, $code, substr($response, 0, $size), substr($response, $size), self::site());
            }
            curl_multi_close($multi);
        }
    }

    public static function inspect(string $path, int $code, string $headers, string $body, string $site = self::HOST): array
    {
        $issues = [];
        $out = ['code' => $code];
        if ($code !== 200 || trim($body) === '') {
            return $out + ['issues' => [$code ? 'Провери HTTP отговора и съдържанието.' : 'Провери достъпа от хостинга и TLS.']];
        }
        if ($path === '/robots.txt') {
            $rules = [];
            $agents = [];
            $started = false;
            foreach (explode("\n", strtolower($body)) as $line) {
                $parts = explode(':', explode('#', $line)[0], 2);
                if (count($parts) !== 2) continue;
                [$key, $value] = array_map('trim', $parts);
                if ($key === 'user-agent') {
                    if ($started) $agents = [];
                    $started = false;
                    $agents[] = $value;
                    $rules[$value] ??= [];
                } elseif (in_array($key, ['allow','disallow'], true)) {
                    $started = true;
                    foreach ($agents as $agent) $rules[$agent][$key][] = $value;
                }
            }
            if (!$rules) $issues[] = 'Провери формата на robots.txt.';
            foreach (['Googlebot','OAI-SearchBot','Google-Extended'] as $bot) {
                $group = $rules[strtolower($bot)] ?? $rules['*'] ?? [];
                $deny = array_intersect(['/', '/*'], $group['disallow'] ?? []) && !in_array('/', $group['allow'] ?? [], true);
                if ($site === self::LIVE && $deny && $bot === 'Googlebot') $issues[] = 'Провери забраната за Googlebot.';
                $out['bots'][$bot] = $deny ? 'Забрана за /' : 'Без обща забрана';
            }
        } elseif (str_ends_with($path, '.xml')) {
            $xml = new DOMDocument();
            if (!@$xml->loadXML($body, LIBXML_NONET) || !in_array($xml->documentElement->localName, ['sitemapindex','urlset'])
                || !$xml->getElementsByTagName('loc')->length) $issues[] = 'Провери XML структурата и адресите в картата.';
        } elseif (str_ends_with($path, '.txt')) {
            if (!preg_match('/^content-type:\s*text\/plain/im', $headers) || str_starts_with(ltrim($body), '<')) $issues[] = 'Върни текстов файл вместо HTML.';
        } else {
            $dom = new DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$body, LIBXML_NONET);
            $x = new DOMXPath($dom);
            $read = fn ($query) => trim($x->evaluate('string('.$query.')'));
            $out['title'] = $read('//title');
            $out['description'] = $read('//meta[@name="description"]/@content');
            $out['h1'] = $read('//h1');
            if ($out['h1'] && (!$out['title'] || !$out['description'])) {
                $out['draft'] = $out['h1'].' | Take Two Studio 1603';
                $out['draft_description'] = $out['h1'].'. Разгледайте работата на Take Two Studio 1603 и се свържете с екипа за повече информация.';
            }
            if (!$out['title']) $issues[] = 'Добави заглавие с услугата и града.';
            if (!$out['description']) $issues[] = 'Добави описание на услугата и начин за запитване.';
            if (!$out['h1'] || $x->query('//h1')->length !== 1) $issues[] = 'Остави едно основно заглавие H1 с текст.';
            if ($read('//link[@rel="canonical"]/@href') !== 'https://'.$site.$path) $issues[] = 'Провери каноничния адрес.';
            $blocked = preg_match('/^x-robots-tag:[^\r\n]*\b(noindex|none)\b/im', $headers)
                || preg_match('/\b(noindex|none)\b/i', $read('//meta[@name="robots"]/@content'));
            if ($site === self::HOST && !$blocked) $issues[] = 'Ограничи индексирането на тестовата страница.';
            if ($site === self::LIVE && $blocked) $issues[] = 'Провери защо индексирането е забранено.';
            $missing = $x->query('//img[not(@alt)]')->length;
            if ($missing) $issues[] = 'Провери изображенията без alt ('.$missing.').';
            $nodes = $x->query('//script[@type="application/ld+json"]');
            if (!$nodes->length) $issues[] = 'Добави подходящи структурирани данни.';
            foreach ($nodes as $node) {
                json_decode($node->textContent);
                if (json_last_error() !== JSON_ERROR_NONE) $issues[] = 'Поправи синтаксиса на JSON-LD.';
            }
        }
        return $out + ['issues' => $issues];
    }
}
