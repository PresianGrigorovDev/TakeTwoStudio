<?php

namespace App\Support\Seo;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class SearchConsole
{
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const API = 'https://www.googleapis.com/webmasters/v3/sites/sc-domain%3Ataketwostudio1603.com/searchAnalytics/query';
    private const MAIL = 'gsc-reader@take-two-studio-1603-seo.iam.gserviceaccount.com';
    private const CACHE = 'lara:seo:gsc:v1';

    public static function report(): array
    {
        if (request()->getHost() !== StageAudit::HOST || auth()->user()?->isAdmin() !== true) {
            abort(403);
        }
        $last = null;
        try {
            $cache = Cache::store('file');
            $last = $cache->get(self::CACHE);
            if ($last && $last['at'] > time() - 86400) return $last;
            $file = dirname(base_path()).'/tts-gsc-reader.json';
            if (!is_readable($file)) return ['warning'=>'Липсва достъпен ключ за GSC.'] + ($last ?? []);
            if (!$cache->add(self::CACHE.':attempt', true, 300)) {
                return ['warning'=>'Следващ опит при отваряне след няколко минути.'] + ($last ?? []);
            }
            $data = self::fetch(json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR));
            $cache->put(self::CACHE, $data, 60 * 86400);
            return $data;
        } catch (\Throwable $e) {
            return ['warning'=>match ($e->getCode()) {
                403 => 'Провери достъпа на gsc-reader до домейна и статуса на API.',
                401, 400 => 'Провери ключа и заявката към Google.',
                429 => 'Достигнат е лимитът на Google.',
                default => 'Неуспешна връзка с GSC. Провери конфигурацията.'
            }] + ($last ?? []);
        }
    }

    private static function fetch(array $key): array
    {
        if (($key['client_email'] ?? '') !== self::MAIL || ($key['type'] ?? '') !== 'service_account') {
            throw new \RuntimeException('', 401);
        }
        $enc = static fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $now = time();
        $jwt = $enc('{"alg":"RS256","typ":"JWT"}').'.'.$enc(json_encode([
            'iss'=>self::MAIL, 'scope'=>'https://www.googleapis.com/auth/webmasters.readonly',
            'aud'=>self::TOKEN, 'iat'=>$now, 'exp'=>$now+600,
        ], JSON_THROW_ON_ERROR));
        if (!openssl_sign($jwt, $sig, $key['private_key'], OPENSSL_ALGO_SHA256)) throw new \RuntimeException('', 401);
        $http = static fn()=>Http::withoutRedirecting()->connectTimeout(3)->timeout(6);
        $res = $http()->asForm()->post(self::TOKEN, [
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion'=>$jwt.'.'.$enc($sig),
        ]);
        if (!$res->successful() || !$token = $res->json('access_token')) throw new \RuntimeException('', $res->status());
        $end = new \DateTimeImmutable('3 days ago', new \DateTimeZone('America/Los_Angeles'));
        $range = ['startDate'=>$end->modify('-27 days')->format('Y-m-d'), 'endDate'=>$end->format('Y-m-d')];
        $data = ['at'=>$now] + $range;
        foreach (['total'=>[], 'query'=>['query'], 'page'=>['page']] as $group=>$dims) {
            $res = $http()->withToken($token)->post(self::API, $range + [
                'type'=>'web', 'dimensions'=>$dims, 'rowLimit'=>10,
                'dimensionFilterGroups'=>[['filters'=>[['dimension'=>'page','operator'=>'includingRegex',
                    'expression'=>'^https?://(www[.])?taketwostudio1603[.]com/'],
                    ['dimension'=>'page','operator'=>'excludingRegex','expression'=>'(?i)/ardes(/|$|[?#])']]]],
            ]);
            if (!$res->successful() || !is_array($res->json())) throw new \RuntimeException('', $res->status());
            $data[$group] = $res->json('rows') ?? [];
        }
        return $data;
    }
}
