<?php

declare(strict_types=1);

namespace App\Http\Middleware\MediosBilling;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Authenticates MediosBilling on the usage API, and nothing else:
 *
 * 1. `Authorization: Bearer <MEDIOSBILLING_USAGE_KEY>`, compared with
 *    hash_equals on the SHA-256 of both values. An empty or unset key never
 *    authenticates.
 * 2. `X-Signature` = hex HMAC-SHA256(key, METHOD\nREQUEST_TARGET\nX-Timestamp\nX-Nonce\nsha256_hex(body)),
 *    where REQUEST_TARGET is the path and query string exactly as sent.
 * 3. `X-Timestamp` (Unix seconds) within ±300 s of the server clock.
 * 4. `X-Nonce` used once: stored with an atomic add (SET NX) for 600 s, only
 *    after the signature matched. If the nonce store is down, fail closed (503).
 *
 * Every rejection answers the same 401 body; the reason is logged, never returned.
 */
class VerifyUsageApiSignature
{
    private const string NONCE_PATTERN = '/\A[A-Za-z0-9_-]{16,128}\z/';

    private const string TIMESTAMP_PATTERN = '/\A\d{1,12}\z/';

    private const string SIGNATURE_PATTERN = '/\A[0-9a-f]{64}\z/';

    private const string MISSING_KEY_LOGGED_CACHE_KEY = 'mediosbilling:usage:missing-key-logged';

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('mediosbilling.usage_api.key');

        if ($key === '') {
            $this->logMissingKeyOnce();

            return $this->unauthorized();
        }

        if (! hash_equals(hash('sha256', $key), hash('sha256', (string) $request->bearerToken()))) {
            return $this->reject($request, 'invalid_key');
        }

        $timestamp = (string) $request->header('X-Timestamp');

        if (preg_match(self::TIMESTAMP_PATTERN, $timestamp) !== 1
            || abs(now()->getTimestamp() - (int) $timestamp) > (int) config('mediosbilling.usage_api.signature_tolerance_seconds')) {
            return $this->reject($request, 'stale_or_invalid_timestamp');
        }

        $nonce = (string) $request->header('X-Nonce');

        if (preg_match(self::NONCE_PATTERN, $nonce) !== 1) {
            return $this->reject($request, 'invalid_nonce');
        }

        $signature = strtolower((string) $request->header('X-Signature'));

        if (preg_match(self::SIGNATURE_PATTERN, $signature) !== 1
            || ! hash_equals(self::sign($key, $request->getMethod(), $request->getRequestUri(), $timestamp, $nonce, $request->getContent()), $signature)) {
            return $this->reject($request, 'invalid_signature');
        }

        try {
            $firstUse = Cache::store(config('mediosbilling.usage_api.nonce_cache_store'))
                ->add("mediosbilling:usage:nonce:{$nonce}", 1, (int) config('mediosbilling.usage_api.nonce_ttl_seconds'));
        } catch (Throwable $exception) {
            Log::error('MediosBilling usage API nonce store is unavailable; request refused.', ['exception' => $exception::class]);

            return response()->json(['name' => 'service_unavailable', 'message' => 'Service temporarily unavailable.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if (! $firstUse) {
            return $this->reject($request, 'replayed_nonce');
        }

        return $next($request);
    }

    /**
     * The hex signature for a request, as MediosBilling must compute it.
     */
    public static function sign(string $key, string $method, string $requestTarget, string $timestamp, string $nonce, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [strtoupper($method), $requestTarget, $timestamp, $nonce, hash('sha256', $body)]), $key);
    }

    private function reject(Request $request, string $reason): JsonResponse
    {
        Log::warning('MediosBilling usage API request rejected.', ['reason' => $reason, 'ip' => $request->ip()]);

        return $this->unauthorized();
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json(['name' => 'unauthorized', 'message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * At most one log line a day across workers while the key is not configured.
     */
    private function logMissingKeyOnce(): void
    {
        $firstTime = rescue(fn (): bool => Cache::add(self::MISSING_KEY_LOGGED_CACHE_KEY, true, now()->addDay()), true, report: false);

        if ($firstTime) {
            Log::warning('MEDIOSBILLING_USAGE_KEY is not configured; the MediosBilling usage API rejects every request.');
        }
    }
}
