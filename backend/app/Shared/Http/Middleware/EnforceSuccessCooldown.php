<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Support\ActionCooldown;
use App\Shared\Support\Phone;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents repeated submissions (default 1 successful request per 60 seconds) without
 * blocking retries after validation (422), stock (409) or delivery (503) failures.
 *
 * Scopes:
 * - actor: authenticated user id, or visitor IP when guest
 * - user: authenticated user id (falls back to IP)
 * - ip: visitor IP
 * - email: normalized request `email` (falls back to actor)
 * - contact: visitor (user or IP) + normalized phone number when valid
 */
final class EnforceSuccessCooldown
{
    public function handle(Request $request, Closure $next, string $action, int $seconds = 60, string $scope = 'actor'): Response
    {
        $keys = $this->keys($request, $scope);

        return ActionCooldown::guard($action, $keys, $seconds, fn (): Response => $next($request));
    }

    /**
     * @return list<string>
     */
    private function keys(Request $request, string $scope): array
    {
        $userId = $request->user()?->getAuthIdentifier() ?? Auth::guard('sanctum')->id();
        $ip = (string) ($request->ip() ?? 'unknown');
        $actor = $userId !== null ? 'user:'.$userId : 'ip:'.$ip;

        return match ($scope) {
            'user' => [$userId !== null ? 'user:'.$userId : 'ip:'.$ip],
            'ip' => ['ip:'.$ip],
            'email' => $this->emailKeys($request, $actor),
            'contact' => $this->contactKeys($request, $actor),
            default => [$actor],
        };
    }

    /**
     * @return list<string>
     */
    private function emailKeys(Request $request, string $fallback): array
    {
        $email = $request->input('email');

        if (! is_string($email) || trim($email) === '') {
            return [$fallback];
        }

        return ['email:'.Str::lower(trim($email))];
    }

    /**
     * @return list<string>
     */
    private function contactKeys(Request $request, string $actor): array
    {
        $keys = [$actor];
        $rawPhone = $request->input('phone');

        if (is_string($rawPhone) && trim($rawPhone) !== '') {
            $normalized = Phone::normalize($rawPhone);

            if (Phone::isValid($normalized)) {
                $keys[] = 'phone:'.$normalized;
            }
        }

        return $keys;
    }
}
