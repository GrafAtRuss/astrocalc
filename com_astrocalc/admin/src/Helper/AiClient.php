<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class AiClient
{
    public static function test(string $provider, array $input): array
    {
        $provider = $provider === 'yandex' ? 'yandex' : 'gigachat';
        $data = AiCatalog::runtime($input);

        if (!AiCatalog::hasCredentials($provider, $data)) {
            return ['ok' => false, 'text' => '', 'error' => 'no_key'];
        }

        $model = AiCatalog::validModel($provider, '');

        if (($data['ai_natal_provider'] ?? '') === $provider) {
            $model = $data['ai_natal_model'];
        } elseif (($data['ai_horoscope_provider'] ?? '') === $provider) {
            $model = $data['ai_horoscope_model'];
        }

        return self::complete($data, $provider, $model, 'Reply with one word and nothing else.', 'pong', 0.0, 32);
    }

    public static function complete(array $data, string $provider, string $model, string $system, string $user, float $temperature = 0.6, int $maxTokens = 2000): array
    {
        $many = self::completeMany($data, $provider, $model, [[
            'id' => 'one',
            'system' => $system,
            'user' => $user,
        ]], $temperature, $maxTokens);

        return $many['one'] ?? ['ok' => false, 'text' => '', 'error' => 'empty'];
    }

    public static function completeMany(array $data, string $provider, string $model, array $items, float $temperature = 0.6, int $maxTokens = 2000): array
    {
        if (!function_exists('curl_init')) {
            return self::failAll($items, 'curl');
        }

        $concurrency = max(1, min(8, (int) ($data['ai_concurrency'] ?? 2)));
        $verify = ($data['ai_gigachat_verify'] ?? '1') !== '0';

        if ($provider === 'yandex') {
            $requests = [];

            foreach ($items as $item) {
                $requests[$item['id']] = self::yandexRequest($data, $model, $item['system'], $item['user'], $temperature, $maxTokens);
            }

            return self::annotateModel(self::multi($requests, $concurrency, true, 'yandex'), $model);
        }

        $token = self::gigachatToken($data, $verify);

        if ($token['ok'] !== true) {
            return self::failAll($items, (string) ($token['error'] ?? 'oauth'));
        }

        $requests = [];

        foreach ($items as $item) {
            $requests[$item['id']] = self::gigachatRequest((string) $token['token'], $model, $item['system'], $item['user'], $temperature, $verify);
        }

        return self::annotateModel(self::multi($requests, $concurrency, $verify, 'gigachat'), $model);
    }

    public static function isModelError(string $error): bool
    {
        $error = strtolower($error);

        return str_contains($error, 'no such model')
            || str_contains($error, 'unknown model')
            || str_contains($error, 'model not found')
            || str_contains($error, 'model_not_found');
    }

    public static function gigachatModelIds(array $data): array
    {
        if (!AiCatalog::hasCredentials('gigachat', $data) || !function_exists('curl_init')) {
            return ['ok' => false, 'ids' => [], 'error' => 'no_key'];
        }

        $key = self::basicKey((string) ($data['ai_gigachat_key'] ?? ''));
        $scope = (string) ($data['ai_gigachat_scope'] ?? 'GIGACHAT_API_PERS');
        $cached = self::readModels($key, $scope);

        if ($cached !== null) {
            return ['ok' => true, 'ids' => $cached, 'error' => ''];
        }

        $verify = ($data['ai_gigachat_verify'] ?? '1') !== '0';
        $token = self::gigachatToken($data, $verify);

        if ($token['ok'] !== true) {
            return ['ok' => false, 'ids' => [], 'error' => (string) ($token['error'] ?? 'oauth')];
        }

        $response = self::get(
            'https://api.giga.chat/v1/models',
            [
                'Accept: application/json',
                'Authorization: Bearer ' . $token['token'],
            ],
            $verify,
            20
        );

        if ($response['ok'] !== true) {
            return ['ok' => false, 'ids' => [], 'error' => (string) $response['error']];
        }

        $json = json_decode($response['body'], true);
        $rows = is_array($json) ? ($json['data'] ?? $json['models'] ?? []) : [];
        $ids = [];

        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $id = trim((string) ($row['id'] ?? ''));
                $type = strtolower((string) ($row['type'] ?? ''));

                if ($id === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $id)) {
                    continue;
                }

                if ($type === 'embedder' || $type === 'embedding' || $type === 'embeddings' || stripos($id, 'embed') !== false) {
                    continue;
                }

                $ids[] = $id;
            }
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return ['ok' => false, 'ids' => [], 'error' => 'empty'];
        }

        self::writeModels($key, $scope, $ids);

        return ['ok' => true, 'ids' => $ids, 'error' => ''];
    }

    private static function annotateModel(array $rows, string $model): array
    {
        if ($model === '') {
            return $rows;
        }

        foreach ($rows as $id => $row) {
            if (!empty($row['ok'])) {
                continue;
            }

            $error = (string) ($row['error'] ?? '');

            if ($error !== '' && stripos($error, $model) === false && self::isModelError($error)) {
                $rows[$id]['error'] = self::clip($error . ' (' . $model . ')');
            }
        }

        return $rows;
    }

    private static function failAll(array $items, string $error): array
    {
        $out = [];

        foreach ($items as $item) {
            $out[$item['id']] = ['ok' => false, 'text' => '', 'error' => $error];
        }

        return $out;
    }

    private static function gigachatToken(array $data, bool $verify): array
    {
        $key = self::basicKey((string) ($data['ai_gigachat_key'] ?? ''));
        $scope = (string) ($data['ai_gigachat_scope'] ?? 'GIGACHAT_API_PERS');
        $cache = self::readToken($key, $scope);

        if ($cache !== null) {
            return ['ok' => true, 'token' => $cache];
        }

        $response = self::once(
            'https://ngw.devices.sberbank.ru:9443/api/v2/oauth',
            [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
                'Authorization: Basic ' . $key,
                'RqUID: ' . self::uuid(),
            ],
            'scope=' . rawurlencode($scope),
            $verify,
            20
        );

        if ($response['ok'] !== true) {
            return ['ok' => false, 'error' => $response['error']];
        }

        $json = json_decode($response['body'], true);
        $token = is_array($json) ? (string) ($json['access_token'] ?? '') : '';

        if ($token === '') {
            return ['ok' => false, 'error' => self::errorFrom((int) $response['code'], (string) $response['body'], '')];
        }

        $expires = (int) (is_array($json) ? ($json['expires_at'] ?? 0) : 0);

        if ($expires > 20000000000) {
            $expires = (int) floor($expires / 1000);
        }

        if ($expires < time() + 120) {
            $expires = time() + 600;
        }

        self::writeToken($key, $scope, $token, $expires);

        return ['ok' => true, 'token' => $token];
    }

    private static function gigachatRequest(string $token, string $model, string $system, string $user, float $temperature, bool $verify): array
    {
        return [
            'url' => 'https://api.giga.chat/v1/chat/completions',
            'headers' => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
            ],
            'body' => json_encode([
                'model' => $model,
                'temperature' => $temperature,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'verify' => $verify,
        ];
    }

    private static function yandexRequest(array $data, string $model, string $system, string $user, float $temperature, int $maxTokens): array
    {
        $folder = (string) ($data['ai_yandex_folder'] ?? '');

        return [
            'url' => 'https://llm.api.cloud.yandex.net/foundationModels/v1/completion',
            'headers' => [
                'Content-Type: application/json',
                'Authorization: Api-Key ' . trim((string) ($data['ai_yandex_key'] ?? '')),
            ],
            'body' => json_encode([
                'modelUri' => 'gpt://' . $folder . '/' . $model,
                'completionOptions' => [
                    'stream' => false,
                    'temperature' => $temperature,
                    'maxTokens' => max(16, $maxTokens),
                ],
                'messages' => [
                    ['role' => 'system', 'text' => $system],
                    ['role' => 'user', 'text' => $user],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'verify' => true,
        ];
    }

    private static function once(string $url, array $headers, string $body, bool $verify, int $timeout): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, self::options($headers, $body, $verify, $timeout));
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $error !== '') {
            return ['ok' => false, 'code' => $code, 'body' => '', 'error' => $error !== '' ? $error : 'curl'];
        }

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'code' => $code, 'body' => (string) $raw, 'error' => self::errorFrom($code, (string) $raw, '')];
        }

        return ['ok' => true, 'code' => $code, 'body' => (string) $raw, 'error' => ''];
    }

    private static function get(string $url, array $headers, bool $verify, int $timeout): array
    {
        $ch = curl_init($url);
        $options = self::options($headers, '', $verify, $timeout);
        $options[CURLOPT_HTTPGET] = true;
        $options[CURLOPT_POST] = false;
        unset($options[CURLOPT_POSTFIELDS]);
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $error !== '') {
            return ['ok' => false, 'code' => $code, 'body' => '', 'error' => $error !== '' ? $error : 'curl'];
        }

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'code' => $code, 'body' => (string) $raw, 'error' => self::errorFrom($code, (string) $raw, '')];
        }

        return ['ok' => true, 'code' => $code, 'body' => (string) $raw, 'error' => ''];
    }

    private static function multi(array $requests, int $concurrency, bool $verify, string $provider): array
    {
        $mh = curl_multi_init();
        $queue = $requests;
        $active = [];
        $out = [];

        $add = static function () use (&$queue, &$active, $mh, $concurrency, $verify): void {
            while (count($active) < $concurrency && $queue) {
                $id = array_key_first($queue);
                $request = $queue[$id];
                unset($queue[$id]);
                $ch = curl_init($request['url']);
                curl_setopt_array($ch, self::options($request['headers'], (string) $request['body'], (bool) ($request['verify'] ?? $verify), 45));
                curl_multi_add_handle($mh, $ch);
                $active[spl_object_id($ch)] = ['id' => $id, 'ch' => $ch];
            }
        };

        $running = 0;
        $guard = 0;

        do {
            $add();
            $guard++;

            if ($guard > 500) {
                break;
            }

            do {
                $status = curl_multi_exec($mh, $running);
            } while ($status === CURLM_CALL_MULTI_PERFORM);

            if ($status !== CURLM_OK) {
                break;
            }

            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $slot = spl_object_id($ch);
                $id = $active[$slot]['id'] ?? '';
                $raw = curl_multi_getcontent($ch);
                $error = curl_error($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch);
                unset($active[$slot]);
                curl_close($ch);

                if ($id === '') {
                    continue;
                }

                if ($error !== '') {
                    $out[$id] = ['ok' => false, 'text' => '', 'error' => self::clip($error)];
                    continue;
                }

                if ($code < 200 || $code >= 300) {
                    $out[$id] = ['ok' => false, 'text' => '', 'error' => self::errorFrom($code, (string) $raw, '')];
                    continue;
                }

                $text = self::textFrom((string) $raw, $provider);
                $out[$id] = $text === ''
                    ? ['ok' => false, 'text' => '', 'error' => 'empty']
                    : ['ok' => true, 'text' => $text, 'error' => ''];
            }

            if ($running > 0) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running > 0 || $queue);

        curl_multi_close($mh);

        foreach (array_keys($requests) as $id) {
            if (!isset($out[$id])) {
                $out[$id] = ['ok' => false, 'text' => '', 'error' => 'empty'];
            }
        }

        return $out;
    }

    private static function options(array $headers, string $body, bool $verify, int $timeout): array
    {
        return [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $verify ? 1 : 0,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
        ];
    }

    private static function textFrom(string $body, string $provider): string
    {
        $json = json_decode($body, true);

        if (!is_array($json)) {
            return '';
        }

        if ($provider === 'yandex') {
            return trim((string) ($json['result']['alternatives'][0]['message']['text'] ?? ''));
        }

        return trim((string) ($json['choices'][0]['message']['content'] ?? ''));
    }

    private static function errorFrom(int $code, string $body, string $curlError): string
    {
        if ($curlError !== '') {
            return self::clip($curlError);
        }

        $json = json_decode($body, true);
        $message = '';

        if (is_array($json)) {
            if (isset($json['error']) && is_array($json['error'])) {
                $message = (string) ($json['error']['message'] ?? '');
            } elseif (isset($json['error']) && is_string($json['error'])) {
                $message = $json['error'];
            }

            if ($message === '') {
                $message = (string) ($json['message'] ?? $json['error_description'] ?? '');
            }
        }

        $message = trim(strip_tags($message));

        if ($message === '') {
            $message = 'HTTP ' . $code;
        }

        return self::clip($message);
    }

    private static function clip(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return function_exists('mb_substr') ? mb_substr($text, 0, 240) : substr($text, 0, 240);
    }

    private static function basicKey(string $key): string
    {
        $key = trim($key);

        if (stripos($key, 'basic ') === 0) {
            $key = trim(substr($key, 6));
        }

        if (str_contains($key, ':')) {
            $key = base64_encode($key);
        }

        return $key;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }

    private static function tokenPath(): string
    {
        $dir = defined('JPATH_CACHE') ? JPATH_CACHE : (defined('JPATH_ROOT') ? JPATH_ROOT . '/cache' : sys_get_temp_dir());

        return rtrim($dir, '/') . '/astrocalc_gigachat_token.php';
    }

    private static function readToken(string $key, string $scope): ?string
    {
        $path = self::tokenPath();

        if (!is_file($path)) {
            return null;
        }

        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^<\\?php.*?\\?>\\s*/s', '', $raw) ?? '';
        $json = json_decode($raw, true);

        if (!is_array($json)) {
            return null;
        }

        if (($json['hash'] ?? '') !== hash('sha256', $key . '|' . $scope)) {
            return null;
        }

        if ((int) ($json['exp'] ?? 0) < time() + 60) {
            return null;
        }

        $token = (string) ($json['token'] ?? '');

        return $token !== '' ? $token : null;
    }

    private static function writeToken(string $key, string $scope, string $token, int $exp): void
    {
        $path = self::tokenPath();
        $dir = dirname($path);

        if (!is_dir($dir)) {
            return;
        }

        $body = "<?php die(); ?>\n" . json_encode([
            'hash' => hash('sha256', $key . '|' . $scope),
            'token' => $token,
            'exp' => $exp,
        ], JSON_UNESCAPED_UNICODE);
        @file_put_contents($path, $body, LOCK_EX);
        @chmod($path, 0600);
    }

    private static function modelsPath(): string
    {
        return dirname(self::tokenPath()) . '/astrocalc_gigachat_models.php';
    }

    private static function readModels(string $key, string $scope): ?array
    {
        $path = self::modelsPath();

        if (!is_file($path)) {
            return null;
        }

        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^<\\?php.*?\\?>\\s*/s', '', $raw) ?? '';
        $json = json_decode($raw, true);

        if (!is_array($json) || ($json['hash'] ?? '') !== hash('sha256', $key . '|' . $scope)) {
            return null;
        }

        if ((int) ($json['exp'] ?? 0) < time()) {
            return null;
        }

        $ids = [];

        foreach ((array) ($json['ids'] ?? []) as $id) {
            $id = (string) $id;

            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $id)) {
                $ids[] = $id;
            }
        }

        return $ids !== [] ? array_values(array_unique($ids)) : null;
    }

    private static function writeModels(string $key, string $scope, array $ids): void
    {
        $path = self::modelsPath();
        $dir = dirname($path);

        if (!is_dir($dir)) {
            return;
        }

        $body = "<?php die(); ?>\n" . json_encode([
            'hash' => hash('sha256', $key . '|' . $scope),
            'ids' => array_values($ids),
            'exp' => time() + 600,
        ], JSON_UNESCAPED_UNICODE);
        @file_put_contents($path, $body, LOCK_EX);
        @chmod($path, 0600);
    }
}
