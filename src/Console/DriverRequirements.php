<?php

declare(strict_types=1);

namespace Paykit\Console;

/**
 * The keys each shipped driver needs before it can take a payment, and the
 * environment variable that fills each one. Shared by paykit:check and
 * paykit:smoke so the two commands never disagree.
 *
 * Every driver in src/Gateways is listed here, and a test fails if one is
 * missing: paykit:check used to answer "not one of the drivers Paykit ships"
 * for any driver it did not know, which was wrong for the nineteen drivers
 * added after 0.2.0.
 */
final class DriverRequirements
{
    /**
     * @var array<string, list<string>>
     */
    public const KEYS = [
        'adyen' => ['api_key', 'merchant_account', 'hmac_key'],
        'checkoutcom' => ['secret_key', 'webhook_secret'],
        'fawry' => ['merchant_code', 'secure_key'],
        'flutterwave' => ['secret_key', 'secret_hash'],
        'geidea' => ['public_key', 'api_password', 'callback_url'],
        'hyperpay' => ['entity_id', 'access_token', 'webhook_secret'],
        'kashier' => ['merchant_id', 'secret_key', 'api_key'],
        'klarna' => ['username', 'password', 'callback_token'],
        'manual' => [],
        'mercadopago' => ['access_token', 'webhook_secret'],
        'mollie' => ['api_key'],
        'moyasar' => ['secret_key', 'webhook_secret'],
        'myfatoorah' => ['api_key', 'webhook_secret'],
        'paymob' => ['secret_key', 'public_key', 'integration_ids', 'hmac_secret'],
        'paypal' => ['client_id', 'client_secret', 'webhook_id'],
        'paystack' => ['secret_key', 'webhook_secret'],
        'paytabs' => ['profile_id', 'server_key'],
        'payu' => ['client_id', 'client_secret', 'pos_id', 'second_key'],
        'razorpay' => ['key_id', 'key_secret', 'webhook_secret'],
        'square' => ['access_token', 'location_id', 'signature_key', 'notification_url'],
        'stripe' => ['secret_key', 'webhook_secret'],
        'tabby' => ['secret_key', 'merchant_code', 'webhook_auth_value'],
        'tamara' => ['api_token', 'notification_token', 'country_code'],
        'tap' => ['secret_key'],
        'telr' => ['store', 'auth_key', 'authorised_url', 'declined_url', 'cancelled_url', 'secret_key'],
        'viva' => ['client_id', 'client_secret', 'source_code', 'webhook_secret'],
        'xendit' => ['secret_key', 'callback_token'],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    public const ENV = [
        'adyen' => [
            'api_key' => 'ADYEN_API_KEY',
            'merchant_account' => 'ADYEN_MERCHANT_ACCOUNT',
            'hmac_key' => 'ADYEN_HMAC_KEY',
        ],
        'checkoutcom' => [
            'secret_key' => 'CHECKOUTCOM_SECRET_KEY',
            'webhook_secret' => 'CHECKOUTCOM_WEBHOOK_SECRET',
        ],
        'fawry' => [
            'merchant_code' => 'FAWRY_MERCHANT_CODE',
            'secure_key' => 'FAWRY_SECURE_KEY',
        ],
        'flutterwave' => [
            'secret_key' => 'FLUTTERWAVE_SECRET_KEY',
            'secret_hash' => 'FLUTTERWAVE_SECRET_HASH',
        ],
        'geidea' => [
            'public_key' => 'GEIDEA_PUBLIC_KEY',
            'api_password' => 'GEIDEA_API_PASSWORD',
            'callback_url' => 'GEIDEA_CALLBACK_URL',
        ],
        'hyperpay' => [
            'entity_id' => 'HYPERPAY_ENTITY_ID',
            'access_token' => 'HYPERPAY_ACCESS_TOKEN',
            'webhook_secret' => 'HYPERPAY_WEBHOOK_SECRET',
        ],
        'kashier' => [
            'merchant_id' => 'KASHIER_MERCHANT_ID',
            'secret_key' => 'KASHIER_SECRET_KEY',
            'api_key' => 'KASHIER_PAYMENT_API_KEY',
        ],
        'klarna' => [
            'username' => 'KLARNA_USERNAME',
            'password' => 'KLARNA_PASSWORD',
            'callback_token' => 'KLARNA_CALLBACK_TOKEN',
        ],
        'manual' => [],
        'mercadopago' => [
            'access_token' => 'MERCADOPAGO_ACCESS_TOKEN',
            'webhook_secret' => 'MERCADOPAGO_WEBHOOK_SECRET',
        ],
        'mollie' => [
            'api_key' => 'MOLLIE_API_KEY',
        ],
        'moyasar' => [
            'secret_key' => 'MOYASAR_SECRET_KEY',
            'webhook_secret' => 'MOYASAR_WEBHOOK_SECRET',
        ],
        'myfatoorah' => [
            'api_key' => 'MYFATOORAH_API_KEY',
            'webhook_secret' => 'MYFATOORAH_WEBHOOK_SECRET',
        ],
        'paymob' => [
            'secret_key' => 'PAYMOB_SECRET_KEY',
            'public_key' => 'PAYMOB_PUBLIC_KEY',
            'integration_ids' => 'PAYMOB_INTEGRATION_IDS',
            'hmac_secret' => 'PAYMOB_HMAC_SECRET',
        ],
        'paypal' => [
            'client_id' => 'PAYPAL_CLIENT_ID',
            'client_secret' => 'PAYPAL_CLIENT_SECRET',
            'webhook_id' => 'PAYPAL_WEBHOOK_ID',
        ],
        'paystack' => [
            'secret_key' => 'PAYSTACK_SECRET_KEY',
            'webhook_secret' => 'PAYSTACK_WEBHOOK_SECRET',
        ],
        'paytabs' => [
            'profile_id' => 'PAYTABS_PROFILE_ID',
            'server_key' => 'PAYTABS_SERVER_KEY',
        ],
        'payu' => [
            'client_id' => 'PAYU_CLIENT_ID',
            'client_secret' => 'PAYU_CLIENT_SECRET',
            'pos_id' => 'PAYU_POS_ID',
            'second_key' => 'PAYU_SECOND_KEY',
        ],
        'razorpay' => [
            'key_id' => 'RAZORPAY_KEY_ID',
            'key_secret' => 'RAZORPAY_KEY_SECRET',
            'webhook_secret' => 'RAZORPAY_WEBHOOK_SECRET',
        ],
        'square' => [
            'access_token' => 'SQUARE_ACCESS_TOKEN',
            'location_id' => 'SQUARE_LOCATION_ID',
            'signature_key' => 'SQUARE_SIGNATURE_KEY',
            'notification_url' => 'SQUARE_NOTIFICATION_URL',
        ],
        'stripe' => [
            'secret_key' => 'STRIPE_SECRET_KEY',
            'webhook_secret' => 'STRIPE_WEBHOOK_SECRET',
        ],
        'tabby' => [
            'secret_key' => 'TABBY_SECRET_KEY',
            'merchant_code' => 'TABBY_MERCHANT_CODE',
            'webhook_auth_value' => 'TABBY_WEBHOOK_AUTH_VALUE',
        ],
        'tamara' => [
            'api_token' => 'TAMARA_API_TOKEN',
            'notification_token' => 'TAMARA_NOTIFICATION_TOKEN',
            'country_code' => 'TAMARA_COUNTRY_CODE',
        ],
        'tap' => [
            'secret_key' => 'TAP_SECRET_KEY',
        ],
        'telr' => [
            'store' => 'TELR_STORE',
            'auth_key' => 'TELR_AUTH_KEY',
            'authorised_url' => 'TELR_AUTHORISED_URL',
            'declined_url' => 'TELR_DECLINED_URL',
            'cancelled_url' => 'TELR_CANCELLED_URL',
            'secret_key' => 'TELR_SECRET_KEY',
        ],
        'viva' => [
            'client_id' => 'VIVA_CLIENT_ID',
            'client_secret' => 'VIVA_CLIENT_SECRET',
            'source_code' => 'VIVA_SOURCE_CODE',
            'webhook_secret' => 'VIVA_WEBHOOK_SECRET',
        ],
        'xendit' => [
            'secret_key' => 'XENDIT_SECRET_KEY',
            'callback_token' => 'XENDIT_CALLBACK_TOKEN',
        ],
    ];

    public static function knows(string $driver): bool
    {
        return isset(self::KEYS[$driver]);
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::KEYS);
    }

    /**
     * The keys this driver is missing, each labelled with its environment
     * variable: "secret_key (PAYMOB_SECRET_KEY)".
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    public static function missing(string $driver, array $config): array
    {
        $labels = [];

        foreach (self::KEYS[$driver] ?? [] as $key) {
            if (self::filled($config[$key] ?? null)) {
                continue;
            }

            $env = self::ENV[$driver][$key] ?? $key;
            $labels[] = $key.' ('.$env.')';
        }

        return $labels;
    }

    public static function filled(mixed $value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        if (is_array($value)) {
            return $value !== [];
        }

        return $value !== null;
    }
}
