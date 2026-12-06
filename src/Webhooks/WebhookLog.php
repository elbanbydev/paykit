<?php

declare(strict_types=1);

namespace Paykit\Webhooks;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Facades\Log;
use Paykit\Data\WebhookEvent;
use Psr\Log\LoggerInterface;

/**
 * One line per callback in the application log, so the question "the gateway
 * says it called us, what happened to it?" has an answer without a debugger
 * and without asking the provider for their delivery log.
 *
 * Off by default (`paykit.webhooks.log.enabled`): a busy merchant gets a line
 * per callback, and that is the application's log to spend, not this
 * package's. When it is on, the decision, the gateway, the reference, the
 * transaction id and the reason for a refusal are written.
 *
 * The gateway payload is never written. A callback body can carry cardholder
 * data - Paymob's `source_data.pan`, a card brand, a masked number - and a log
 * file is not a place for it. What is written is the package's own summary.
 */
final readonly class WebhookLog
{
    public const ACCEPTED = 'accepted';

    public const DUPLICATE = 'duplicate';

    public const STALE = 'stale';

    public const REJECTED = 'rejected';

    public const INVALID = 'invalid';

    public function __construct(private ConfigRepository $config) {}

    public function enabled(): bool
    {
        $settings = $this->settings();

        return (bool) ($settings['enabled'] ?? false);
    }

    /**
     * The channel it writes to, or null for the application's default channel.
     */
    public function channel(): ?string
    {
        $channel = $this->settings()['channel'] ?? null;

        return is_string($channel) && trim($channel) !== '' ? trim($channel) : null;
    }

    /**
     * @param  string  $decision  One of the class constants.
     * @param  string  $gateway  The gateway name from the route, or the event's own.
     * @param  string|null  $reason  Why it was refused. Never a secret: the
     *                               exceptions this comes from are built without one.
     */
    public function record(
        string $decision,
        string $gateway,
        ?WebhookEvent $event = null,
        ?string $reason = null,
        ?string $ip = null,
    ): void {
        if (! $this->enabled()) {
            return;
        }

        $context = array_filter([
            'decision' => $decision,
            'gateway' => mb_substr($gateway, 0, 40),
            'status' => $event?->status->value,
            'reference' => $event?->reference,
            'order_id' => $event?->orderId,
            'transaction_id' => $event?->transactionId,
            'reason' => $reason === null ? null : mb_substr($reason, 0, 200),
            'ip' => $ip,
        ], static fn (?string $value): bool => $value !== null && $value !== '');

        $this->logger()->log($this->level($decision), 'Paykit webhook '.$decision, $context);
    }

    /**
     * A refused signature is a warning: either a key is wrong or someone is
     * posting junk at the endpoint. Both are worth seeing without turning on
     * debug logging for everything else.
     */
    private function level(string $decision): string
    {
        return match ($decision) {
            self::REJECTED, self::INVALID => 'warning',
            default => 'info',
        };
    }

    private function logger(): LoggerInterface
    {
        $channel = $this->channel();

        return $channel === null ? Log::driver() : Log::channel($channel);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        $webhooks = $this->config->get('paykit.webhooks');
        $log = is_array($webhooks) ? ($webhooks['log'] ?? null) : null;

        return is_array($log) ? $log : [];
    }
}
