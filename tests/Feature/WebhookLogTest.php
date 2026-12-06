<?php

declare(strict_types=1);

use Illuminate\Log\Logger;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use Paykit\Gateways\Paymob\PaymobSignature;

/**
 * A log channel that keeps every record in memory, so a test can read what the
 * package wrote without touching the filesystem.
 */
function paykitWebhookLog(bool $enabled = true, ?string $channel = 'paykit-test'): TestHandler
{
    $handler = new TestHandler;
    $logger = new Logger(new Monolog('paykit', [$handler]));

    Log::extend('paykit-test', fn (): Logger => $logger);

    config([
        'logging.channels.paykit-test' => ['driver' => 'paykit-test'],
        'paykit.webhooks.log.enabled' => $enabled,
        'paykit.webhooks.log.channel' => $channel,
    ]);

    return $handler;
}

/**
 * @param  array<string, mixed>  $payload
 */
function paykitSignedCallback(array $payload, string $secret = 'test-hmac-secret'): string
{
    return '/paykit/webhooks/paymob?hmac='.PaymobSignature::compute($payload['obj'], $secret);
}

it('writes nothing when the webhook log is off', function () {
    $handler = paykitWebhookLog(enabled: false);

    $payload = $this->fixture('paymob/transaction-processed.json');

    $this->postJson(paykitSignedCallback($payload), $payload)->assertOk();

    expect($handler->getRecords())->toBeEmpty();
});

it('writes nothing when the log is on but no channel is set and the default one is not ours', function () {
    $handler = paykitWebhookLog(channel: null);

    $payload = $this->fixture('paymob/transaction-processed.json');

    $this->postJson(paykitSignedCallback($payload), $payload)->assertOk();

    // The default channel in Testbench is a single file, not this handler.
    expect($handler->getRecords())->toBeEmpty();
});

it('logs an accepted callback with the decision and the reference', function () {
    $handler = paykitWebhookLog();

    $payload = $this->fixture('paymob/transaction-processed.json');

    $this->postJson(paykitSignedCallback($payload), $payload)->assertOk()->assertJson(['status' => 'ok']);

    $records = $handler->getRecords();

    expect($records)->toHaveCount(1);

    $record = $records[0];

    expect($record['level'])->toBe(Monolog::INFO)
        ->and($record['message'])->toContain('accepted')
        ->and($record['context'])->toMatchArray([
            'decision' => 'accepted',
            'gateway' => 'paymob',
            'status' => 'succeeded',
            'reference' => 'ORDER-1042',
            'order_id' => '217503754',
            'transaction_id' => '192036465',
        ])
        ->and($record['context'])->not->toHaveKey('reason');
});

it('never writes the gateway payload into the log', function () {
    $handler = paykitWebhookLog();

    $payload = $this->fixture('paymob/transaction-processed.json');

    $this->postJson(paykitSignedCallback($payload), $payload)->assertOk();

    $records = $handler->getRecords();
    $written = json_encode($records[0]['context']).' '.$records[0]['message'];

    // The fixture carries source_data.pan and the card sub type.
    expect($written)->not->toContain('2346')
        ->and($written)->not->toContain('source_data')
        ->and($written)->not->toContain('MasterCard')
        ->and($written)->not->toContain('192036465,');
});

it('logs a repeated callback as a duplicate', function () {
    $handler = paykitWebhookLog();

    $payload = $this->fixture('paymob/transaction-processed.json');
    $url = paykitSignedCallback($payload);

    $this->postJson($url, $payload)->assertOk()->assertJson(['status' => 'ok']);
    $this->postJson($url, $payload)->assertOk()->assertJson(['status' => 'duplicate']);

    $records = $handler->getRecords();

    expect($records)->toHaveCount(2)
        ->and($records[1]['context']['decision'])->toBe('duplicate')
        ->and($records[1]['context']['reference'])->toBe('ORDER-1042');
});

it('logs an out-of-order callback as stale', function () {
    $handler = paykitWebhookLog();

    $newer = $this->fixture('paymob/transaction-processed.json');
    $newer['obj']['created_at'] = '2026-11-30T10:00:00.000000';
    $newer['obj']['id'] = 111111111;

    $older = $this->fixture('paymob/transaction-processed.json');
    $older['obj']['created_at'] = '2026-11-30T09:00:00.000000';
    $older['obj']['id'] = 222222222;

    $this->postJson(paykitSignedCallback($newer), $newer)->assertOk()->assertJson(['status' => 'ok']);
    $this->postJson(paykitSignedCallback($older), $older)->assertOk()->assertJson(['status' => 'stale']);

    $records = $handler->getRecords();

    expect($records)->toHaveCount(2)
        ->and($records[1]['context']['decision'])->toBe('stale')
        ->and($records[1]['context']['transaction_id'])->toBe('222222222');
});

it('logs a refused signature as a warning with a reason and no secret', function () {
    $handler = paykitWebhookLog();

    $payload = $this->fixture('paymob/transaction-processed.json');

    $this->postJson('/paykit/webhooks/paymob?hmac='.str_repeat('a', 128), $payload)
        ->assertStatus(401)
        ->assertJson(['status' => 'rejected']);

    $records = $handler->getRecords();

    expect($records)->toHaveCount(1)
        ->and($records[0]['level'])->toBe(Monolog::WARNING)
        ->and($records[0]['context']['decision'])->toBe('rejected')
        ->and($records[0]['context']['reason'])->toBeString()->not->toBe('')
        ->and(json_encode($records[0]))->not->toContain('test-hmac-secret');
});

it('logs an unknown gateway as invalid', function () {
    $handler = paykitWebhookLog();

    $this->postJson('/paykit/webhooks/not-a-gateway', ['hello' => 'world'])->assertNotFound();

    $records = $handler->getRecords();

    expect($records)->toHaveCount(1)
        ->and($records[0]['level'])->toBe(Monolog::WARNING)
        ->and($records[0]['context']['decision'])->toBe('invalid')
        ->and($records[0]['context']['gateway'])->toBe('not-a-gateway')
        ->and($records[0]['context']['reason'])->toBe('unknown gateway');
});

it('writes a short gateway name even when the route carries a long one', function () {
    $handler = paykitWebhookLog();

    $this->postJson('/paykit/webhooks/'.str_repeat('x', 300), [])->assertNotFound();

    $records = $handler->getRecords();

    expect($records)->toHaveCount(1)
        ->and(mb_strlen($records[0]['context']['gateway']))->toBe(40);
});
