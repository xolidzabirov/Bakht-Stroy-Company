<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cooldown recorded only AFTER an action succeeds (2xx), so validation/stock/mail errors
 * never lock the visitor out while duplicate successful submissions within the window are rejected (429).
 */
final class ActionCooldown
{
    /**
     * Seconds left until another successful request is allowed, or 0 when open.
     *
     * @param  list<string>  $keys
     */
    public static function remainingSeconds(string $action, array $keys): int
    {
        $now = now()->getTimestamp();
        $maxRemaining = 0;

        foreach ($keys as $key) {
            $until = Cache::get(self::cacheKey($action, $key));

            if (is_numeric($until)) {
                $maxRemaining = max($maxRemaining, (int) $until - $now);
            }
        }

        return max(0, $maxRemaining);
    }

    /**
     * Marks every key for `$seconds` from now so retries within the window get 429.
     *
     * @param  list<string>  $keys
     */
    public static function mark(string $action, array $keys, int $seconds): void
    {
        if ($seconds <= 0) {
            return;
        }

        $until = now()->getTimestamp() + $seconds;

        foreach (array_unique($keys) as $key) {
            Cache::put(self::cacheKey($action, $key), $until, $seconds);
        }
    }

    /**
     * Executes `$callback` serialized per primary actor key, enforcing cooldown only on 2xx success.
     *
     * @param  list<string>  $keys
     * @param  callable(): Response  $callback
     */
    public static function guard(string $action, array $keys, int $seconds, callable $callback): Response
    {
        $primary = $keys[0] ?? 'global';
        $lockKey = 'cooldown-lock:'.$action.':'.sha1($primary);

        return Cache::lock($lockKey, 10)->block(5, function () use ($action, $keys, $seconds, $callback): Response {
            if (($wait = self::remainingSeconds($action, $keys)) > 0) {
                return self::tooManyResponse($wait);
            }

            $response = $callback();

            if ($response->isSuccessful()) {
                self::mark($action, $keys, $seconds);
            }

            return $response;
        });
    }

    /**
     * Typed JsonResponse variant for controllers so return types remain explicit for OpenAPI and PHPStan.
     *
     * @param  list<string>  $keys
     * @param  callable(): JsonResponse  $callback
     */
    public static function guardJson(string $action, array $keys, int $seconds, callable $callback): JsonResponse
    {
        /** @var JsonResponse $response */
        $response = self::guard($action, $keys, $seconds, $callback);

        return $response;
    }

    public static function tooManyResponse(int $seconds): JsonResponse
    {
        $wait = max(1, $seconds);

        return new JsonResponse([
            'message' => "Запрос уже выполнен. Повторная отправка доступна через {$wait} сек.",
            'code' => 'TOO_MANY_REQUESTS',
        ], Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) $wait]);
    }

    private static function cacheKey(string $action, string $key): string
    {
        return 'cooldown:'.$action.':'.sha1($key);
    }
}
