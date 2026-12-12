<?php

declare(strict_types=1);

namespace Paykit\Idempotency;

use Closure;
use Paykit\Contracts\IdempotencyStore;
use Paykit\Data\PaymentSession;
use Paykit\Exceptions\ConcurrentPaymentException;
use Throwable;

/**
 * One idempotency key, one payment.
 *
 * Reading the key and then writing it is not enough: two requests that arrive
 * together both read nothing and both charge. So the store hands out a claim
 * first, and only the request that wins the claim reaches the gateway. The
 * loser waits for the winner's session, and if it never appears it is told so
 * rather than being allowed to create a second payment.
 *
 * The key is scoped to the gateway it was used on. A merchant who retries a
 * failed payment on a second gateway reuses the same key on purpose, and an
 * unscoped store would hand back the first gateway's session - a Stripe
 * redirect for a payment the application thinks it made through Paymob, and no
 * payment at all through the gateway it asked for.
 */
final class IdempotentCreation
{
    /** How long a claim lives. Long enough for a slow gateway, short enough
     * that a crashed request does not block retries for long. */
    public const CLAIM_TTL = 60;

    /** How long the loser waits for the winner, in 50 ms steps. */
    public const WAIT_ATTEMPTS = 20;

    public const WAIT_MICROSECONDS = 50_000;

    /**
     * @param  Closure(): PaymentSession  $create
     * @param  string|null  $gateway  The driver the key belongs to, so the same
     *                                key on another gateway is a different payment.
     *
     * @throws ConcurrentPaymentException
     */
    public static function run(?IdempotencyStore $store, ?string $key, int $ttl, Closure $create, ?string $gateway = null): PaymentSession
    {
        if ($store === null || $key === null || trim($key) === '') {
            return $create();
        }

        $key = self::scope($key, $gateway);

        $cached = $store->get($key);

        if ($cached instanceof PaymentSession) {
            return $cached;
        }

        if (! $store->claim($key, min(self::CLAIM_TTL, max(1, $ttl)))) {
            for ($attempt = 0; $attempt < self::WAIT_ATTEMPTS; $attempt++) {
                usleep(self::WAIT_MICROSECONDS);

                $cached = $store->get($key);

                if ($cached instanceof PaymentSession) {
                    return $cached;
                }
            }

            throw ConcurrentPaymentException::forKey($key);
        }

        try {
            $session = $create();
        } catch (Throwable $exception) {
            $store->forget($key);

            throw $exception;
        }

        $store->put($key, $session, $ttl);

        return $session;
    }

    /**
     * The key the store actually holds: the gateway, then the merchant's key.
     * A driver that names no gateway keeps the bare key, which is what a
     * custom driver registered through Paykit::extend() would get.
     */
    private static function scope(string $key, ?string $gateway): string
    {
        $gateway = $gateway === null ? '' : trim($gateway);

        return $gateway === '' ? $key : $gateway.':'.$key;
    }
}
