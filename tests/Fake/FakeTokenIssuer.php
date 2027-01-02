<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use OpenSSLAsymmetricKey;

use function assert;
use function base64_encode;
use function hash_hmac;
use function is_array;
use function is_string;
use function json_encode;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_sign;
use function rtrim;
use function strtr;

use const JSON_THROW_ON_ERROR;
use const OPENSSL_ALGO_SHA256;
use const OPENSSL_KEYTYPE_RSA;

/** Signs tokens without the library under test, so both sides cannot share a mistake. */
final readonly class FakeTokenIssuer
{
    public const string ISSUER = 'https://issuer.example.com/';
    public const string AUDIENCE = 'https://api.example.com/';
    public const string SUBJECT = 'partner-1';

    /** 2027-01-02T00:00:00Z */
    public const int NOW = 1798848000;

    private OpenSSLAsymmetricKey $key;

    public function __construct()
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        assert($key instanceof OpenSSLAsymmetricKey);
        $this->key = $key;
    }

    public function publicKey(): string
    {
        $details = openssl_pkey_get_details($this->key);
        assert(is_array($details) && is_string($details['key']));

        return $details['key'];
    }

    /** @return array<string, string> */
    public function env(): array
    {
        return [
            'CMS_TOKEN_ISSUER' => self::ISSUER,
            'CMS_TOKEN_AUDIENCE' => self::AUDIENCE,
            'CMS_TOKEN_PUBLIC_KEY' => base64_encode($this->publicKey()),
        ];
    }

    /** @param array<string, mixed> $claims overrides; null removes the claim */
    public function token(array $claims = []): string
    {
        $payload = $this->payload(['alg' => 'RS256'], $claims);
        openssl_sign($payload, $signature, $this->key, OPENSSL_ALGO_SHA256);
        assert(is_string($signature));

        return $payload . '.' . $this->encode($signature);
    }

    /** Claims to need no signature. */
    public function unsigned(string $signature): string
    {
        return $this->payload(['alg' => 'none'], []) . '.' . $this->encode($signature);
    }

    /** Uses the published key as an HMAC secret. */
    public function signedWithPublicKey(): string
    {
        $payload = $this->payload(['alg' => 'HS256'], []);

        return $payload . '.' . $this->encode(hash_hmac('sha256', $payload, $this->publicKey(), true));
    }

    /**
     * @param array<string, string> $header
     * @param array<string, mixed>  $claims
     */
    private function payload(array $header, array $claims): string
    {
        $merged = $claims + [
            'iss' => self::ISSUER,
            'aud' => self::AUDIENCE,
            'sub' => self::SUBJECT,
            'iat' => self::NOW - 60,
            'nbf' => self::NOW - 60,
            'exp' => self::NOW + 300,
        ];
        foreach ($merged as $name => $value) {
            if ($value !== null) {
                continue;
            }

            unset($merged[$name]);
        }

        return $this->encode(json_encode($header + ['typ' => 'JWT'], JSON_THROW_ON_ERROR))
            . '.' . $this->encode(json_encode($merged, JSON_THROW_ON_ERROR));
    }

    private function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
