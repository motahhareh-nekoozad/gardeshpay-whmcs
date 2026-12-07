<?php

namespace GardeshPay\Whmcs;

final class Client
{
    private string $apiKey;
    private string $hmacSecret;
    private string $baseUrl;

    public function __construct(string $apiKey, string $hmacSecret, string $baseUrl)
    {
        $this->apiKey = trim($apiKey);
        $this->hmacSecret = trim($hmacSecret);
        $this->baseUrl = rtrim(trim($baseUrl), '/');
    }

    public function createPayment(array $input): array
    {
        $body = array_filter([
            'orderRef' => $input['orderRef'] ?? null,
            'amountRial' => $input['amountRial'] ?? null,
            'returnUrl' => $input['returnUrl'] ?? null,
            'description' => $input['description'] ?? null,
            'customerMobile' => $input['customerMobile'] ?? null,
            'customerFullName' => $input['customerFullName'] ?? null,
        ], static fn($v) => $v !== null && $v !== '');

        return $this->request('POST', '/payments', $body, Hmac::newIdempotencyKey());
    }

    public function verifyPayment(string $paymentId): array
    {
        return $this->request(
            'POST',
            '/payments/' . rawurlencode($paymentId) . '/verify',
            null,
            Hmac::newIdempotencyKey()
        );
    }

    private function request(string $method, string $path, ?array $body, ?string $idem): array
    {
        $pathWithQuery = (isset($path[0]) && $path[0] === '/') ? $path : '/' . $path;
        $url = $this->baseUrl . $pathWithQuery;
        $bodyText = ($method === 'GET' || $body === null)
            ? ''
            : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $timestamp = (string) time();
        $nonce = Hmac::newNonce();
        $signature = Hmac::signMerchantRequest(
            $this->hmacSecret,
            $method,
            '/v1' . $pathWithQuery,
            $timestamp,
            $nonce,
            $bodyText
        );

        $headers = [
            'Accept: application/json',
            'X-Api-Key: ' . $this->apiKey,
            'X-Timestamp: ' . $timestamp,
            'X-Nonce: ' . $nonce,
            'X-Signature: ' . $signature,
        ];
        if ($bodyText !== '') {
            $headers[] = 'Content-Type: application/json';
        }
        if ($idem) {
            $headers[] = 'Idempotency-Key: ' . $idem;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $bodyText !== '' ? $bodyText : null,
        ]);
        $text = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($text === false) {
            throw new \RuntimeException($err ?: 'network error');
        }

        $json = json_decode($text, true);
        if ($status < 200 || $status >= 300) {
            $msg = is_array($json) ? ($json['detail'] ?? $json['title'] ?? null) : null;
            throw new \RuntimeException($msg ?: ('HTTP ' . $status), $status);
        }
        if (is_array($json) && isset($json['data']) && is_array($json['data'])) {
            return $json['data'];
        }
        return is_array($json) ? $json : [];
    }
}
