<?php
/**
 * GardeshPay WHMCS Gateway
 * https://github.com/motahhareh-nekoozad/gardeshpay-whmcs
 */

if (!defined('WHMCS')) {
    exit('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/Hmac.php';
require_once __DIR__ . '/lib/Client.php';

use GardeshPay\Whmcs\Client as GardeshPayClient;

function gardeshpay_MetaData()
{
    return [
        'DisplayName' => 'GardeshPay',
        'APIVersion' => '1.1',
    ];
}

function gardeshpay_config()
{
    return [
        'FriendlyName' => ['Type' => 'System', 'Value' => 'GardeshPay'],
        'apiKey' => ['FriendlyName' => 'API Key', 'Type' => 'text', 'Size' => '50'],
        'hmacSecret' => ['FriendlyName' => 'HMAC Secret', 'Type' => 'password', 'Size' => '50'],
        'baseUrl' => [
            'FriendlyName' => 'Base URL',
            'Type' => 'text',
            'Size' => '80',
            'Description' => 'Include /v1, e.g. https://api.example.com/v1',
        ],
    ];
}

function gardeshpay_link($params)
{
    $invoiceId = (string) $params['invoiceid'];
    $amount = (int) round((float) $params['amount']); // treat as Rials
    $systemUrl = rtrim($params['systemurl'], '/');
    $returnUrl = $systemUrl . '/modules/gateways/callback/gardeshpay.php?invoiceid=' . urlencode($invoiceId);

    try {
        $client = new GardeshPayClient($params['apiKey'], $params['hmacSecret'], $params['baseUrl']);
        $payment = $client->createPayment([
            'orderRef' => 'WHMCS-' . $invoiceId,
            'amountRial' => $amount,
            'returnUrl' => $returnUrl,
            'description' => 'WHMCS Invoice #' . $invoiceId,
            'customerMobile' => $params['clientdetails']['phonenumber'] ?? null,
            'customerFullName' => trim(($params['clientdetails']['firstname'] ?? '') . ' ' . ($params['clientdetails']['lastname'] ?? '')) ?: null,
        ]);

        $paymentId = $payment['paymentId'] ?? '';
        $redirect = $payment['startPayUrl'] ?? $payment['checkoutUrl'] ?? '';
        if ($paymentId === '' || $redirect === '') {
            return '<p>GardeshPay: invalid create response</p>';
        }

        // Persist payment id for callback (WHMCS gateway logs / session)
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['gardeshpay_payment_' . $invoiceId] = $paymentId;

        return '<form method="get" action="' . htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') . '">'
            . '<input type="submit" value="پرداخت با گردش‌پی"/>'
            . '</form>';
    } catch (Throwable $e) {
        return '<p>GardeshPay error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
