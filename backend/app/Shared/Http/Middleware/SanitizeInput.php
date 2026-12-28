<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Strips null bytes (which crash PostgreSQL with SQLSTATE 22021), ASCII control chars,
 * bidi-override characters and zero-width invisible spoofing characters from string inputs.
 * Passwords, one-time tokens and webhook payloads are left untouched.
 */
final class SanitizeInput extends TransformsRequest
{
    private const SKIP_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'refresh_token',
        'registration_token',
        'code',
    ];

    /**
     * @param  Request  $request
     */
    public function handle($request, Closure $next): mixed
    {
        if ($request->is('api/v1/telegram/webhook')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    protected function transform($key, $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $leaf = Str::afterLast((string) $key, '.');

        if (in_array($leaf, self::SKIP_KEYS, true)) {
            return $value;
        }

        // Remove null bytes + ASCII controls except tab (\x09), LF (\x0A) and CR (\x0D).
        $cleaned = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
        // Remove invisible zero-width and bidi override spoofing sequences (keep ZWJ only if surrounding visible text exists).
        $cleaned = (string) preg_replace('/[\x{200B}\x{200C}\x{FEFF}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $cleaned);
        $trimmed = trim($cleaned);

        if ($trimmed === '' || trim((string) preg_replace('/\x{200D}+/u', '', $trimmed)) === '') {
            return null;
        }

        return $trimmed;
    }
}
