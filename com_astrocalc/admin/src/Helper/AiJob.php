<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

class AiJob
{
    public static function cron(string $period): array
    {
        $period = self::period($period);

        if ($period === '') {
            foreach (['today', 'tomorrow', 'yesterday', 'day_after', 'week', 'month', 'year'] as $candidate) {
                if (self::pending($candidate, false) > 0) {
                    return self::run($candidate, false, 22);
                }
            }

            return self::emptyResult('today', 'ready');
        }

        if (self::pending($period, false) < 1) {
            return self::emptyResult($period, 'ready');
        }

        return self::run($period, false, 22);
    }

    public static function manual(string $period, bool $rewrite): array
    {
        $period = self::period($period);

        if ($period === '') {
            $period = 'today';
        }

        return self::run($period, $rewrite, 28);
    }

    private static function run(string $period, bool $rewrite, int $budget): array
    {
        $data = AiCatalog::runtime();

        if (!AiCatalog::ready('horoscope', $data)) {
            return self::emptyResult($period, 'off');
        }

        $choice = AiCatalog::choice('horoscope', $data);
        $jobs = self::jobs();
        $pending = [];

        if ($rewrite) {
            $pending = array_slice($jobs, self::cursor($period));
        } else {
            foreach ($jobs as $job) {
                $state = ForecastHelper::aiState($job['sign'], $job['code'], $period);
                $fresh = (int) ($state['version'] ?? 0) >= 5
                    && !empty($state['ai'])
                    && ($state['provider'] ?? '') === $choice['provider']
                    && ($state['model'] ?? '') === $choice['model'];
                $cool = self::cooling($state);

                if (!$fresh && !$cool) {
                    $pending[] = $job;
                }
            }
        }

        if ($pending === []) {
            if ($rewrite) {
                self::cursor($period, 0, true);
            }

            return self::emptyResult($period, 'ready', count($jobs));
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit($budget + 20);
        }

        $blocked = self::unavailableModel($data, $choice);

        if ($blocked !== null) {
            return $blocked + ['period' => $period];
        }

        $skipped = count($jobs) - count($pending);
        $written = 0;
        $failed = 0;
        $error = '';
        $deadline = microtime(true) + $budget;
        $concurrency = max(1, min(8, (int) $data['ai_concurrency']));
        $done = 0;

        while ($pending && microtime(true) < $deadline) {
            $batch = array_splice($pending, 0, $concurrency);
            $items = [];
            $payloads = [];

            foreach ($batch as $job) {
                $id = $job['sign'] . '|' . $job['code'];
                $payload = ForecastHelper::compose($job['sign'], $job['code'], $period);
                $payloads[$id] = $payload;
                $items[] = [
                    'id' => $id,
                    'system' => 'You are an astrology editor. Use only the facts given. Do not invent planets, signs, degrees, houses, aspects or scores. Reply with one JSON object and no markdown.',
                    'user' => AiWriter::horoscopePrompt($payload, $job['name']),
                ];
            }

            $results = AiClient::completeMany($data, $choice['provider'], $choice['model'], $items);

            foreach ($batch as $job) {
                $id = $job['sign'] . '|' . $job['code'];
                $done++;
                $parsed = !empty($results[$id]['ok'])
                    ? AiWriter::parse((string) $results[$id]['text'], ['general', 'love', 'work', 'health'])
                    : null;

                if ($parsed !== null) {
                    $titles = in_array($job['code'], LangHelper::CODES, true)
                        ? []
                        : AiWriter::titles((string) $results[$id]['text'], ['general', 'love', 'work', 'health']);
                    ForecastHelper::storeAi($payloads[$id], $parsed, $choice['provider'], $choice['model'], $titles);
                    $written++;
                    continue;
                }

                $failed++;
                $jobError = (string) ($results[$id]['error'] ?? 'empty');

                if ($error === '') {
                    $error = $jobError;
                }

                ForecastHelper::storeBank($payloads[$id], $jobError);

                if (AiClient::isModelError($jobError)) {
                    break 2;
                }
            }
        }

        if ($rewrite) {
            $next = self::cursor($period) + $done;

            if (!$pending) {
                self::cursor($period, 0, true);
            } else {
                self::cursor($period, $next, false);
            }
        }

        return [
            'ok' => $failed === 0,
            'period' => $period,
            'written' => $written,
            'failed' => $failed,
            'skipped' => $skipped,
            'remaining' => count($pending),
            'detail' => $error,
            'state' => count($pending) === 0 && $failed === 0 ? 'ready' : 'partial',
        ];
    }

    private static function pending(string $period, bool $rewrite): int
    {
        if ($rewrite) {
            return count(self::jobs());
        }

        $data = AiCatalog::runtime();

        if (!AiCatalog::ready('horoscope', $data)) {
            return 0;
        }

        $choice = AiCatalog::choice('horoscope', $data);
        $count = 0;

        foreach (self::jobs() as $job) {
            $state = ForecastHelper::aiState($job['sign'], $job['code'], $period);
            $fresh = (int) ($state['version'] ?? 0) >= 5
                && !empty($state['ai'])
                && ($state['provider'] ?? '') === $choice['provider']
                && ($state['model'] ?? '') === $choice['model'];
            $cool = self::cooling($state);

            if (!$fresh && !$cool) {
                $count++;
            }
        }

        return $count;
    }

    private static function jobs(): array
    {
        $jobs = [];

        foreach (ForecastHelper::signKeys() as $sign) {
            foreach (LangHelper::installed() as $lang) {
                $jobs[] = [
                    'sign' => $sign,
                    'code' => $lang['code'],
                    'name' => $lang['name'],
                    'tag' => $lang['tag'],
                ];
            }
        }

        return $jobs;
    }

    private static function period(string $period): string
    {
        return in_array($period, HoroscopeHelper::PERIODS, true) ? $period : '';
    }

    private static function cursor(string $period, ?int $value = null, bool $clear = false): int
    {
        try {
            $session = Factory::getApplication()->getSession();
        } catch (\Throwable $e) {
            return 0;
        }

        $key = 'astrocalc_ai_cursor';

        if ($clear) {
            $session->set($key, []);

            return 0;
        }

        $state = $session->get($key, []);

        if (!is_array($state) || ($state['period'] ?? '') !== $period || (int) ($state['stamp'] ?? 0) < time() - 3600) {
            $state = ['period' => $period, 'offset' => 0, 'stamp' => time()];
        }

        if ($value !== null) {
            $state['offset'] = $value;
            $state['stamp'] = time();
            $session->set($key, $state);
        }

        return (int) ($state['offset'] ?? 0);
    }

    private static function unavailableModel(array $data, array $choice): ?array
    {
        if (($choice['provider'] ?? '') !== 'gigachat') {
            return null;
        }

        $listed = AiClient::gigachatModelIds($data);

        if (empty($listed['ok'])) {
            return null;
        }

        $model = (string) ($choice['model'] ?? '');
        $ids = is_array($listed['ids'] ?? null) ? $listed['ids'] : [];

        if ($model !== '' && in_array($model, $ids, true)) {
            return null;
        }

        return [
            'ok' => false,
            'written' => 0,
            'failed' => 0,
            'skipped' => 0,
            'remaining' => 0,
            'detail' => $model . '|' . implode(', ', $ids),
            'state' => 'model',
        ];
    }

    private static function cooling(array $state): bool
    {
        if (AiClient::isModelError((string) ($state['ai_error'] ?? ''))) {
            return false;
        }

        return (int) ($state['ai_error_at'] ?? 0) > time() - 900;
    }

    private static function emptyResult(string $period, string $state, int $skipped = 0): array
    {
        return [
            'ok' => $state === 'ready',
            'period' => $period,
            'written' => 0,
            'failed' => 0,
            'skipped' => $skipped,
            'remaining' => 0,
            'detail' => '',
            'state' => $state,
        ];
    }
}
