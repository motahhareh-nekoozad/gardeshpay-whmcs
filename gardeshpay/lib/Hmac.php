<?php

namespace GardeshPay\Whmcs;

final class Hmac
{
    public static function sha256Hex(string $body): string
    {
        return hash('sha256', $body);
    }

    public static function signMerchantRequest(
        string $secret,
        string $method,
        string $pathWithQuery,
        string $timestamp,
        string $nonce,
        string $body
    ): string {
        $canonical = implode("\n", [
            strtoupper($method),
            $pathWithQuery,
            $timestamp,
            $nonce,
            self::sha256Hex($body),
        ]);
        return base64_encode(hash_hmac('sha256', $canonical, $secret, true));
    }

    public static function newNonce(): string
    {
        return 'n-' . self::uuid();
    }

    public static function newIdempotencyKey(): string
    {
        return self::uuid();
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
