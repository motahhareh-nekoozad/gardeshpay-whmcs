<?php
/**
 * WHMCS callback / return — verify before marking invoice paid.
 * Deploy as: modules/gateways/callback/gardeshpay.php
 * (Module lives in modules/gateways/gardeshpay/)
 */

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../gardeshpay/lib/Hmac.php';
require_once __DIR__ . '/../gardeshpay/lib/Client.php';

use GardeshPay\Whmcs\Client as GardeshPayClient;

$gatewayParams = getGatewayVariables('gardeshpay');
if (empty($gatewayParams['type'])) {
    exit('Module not activated');
}

$invoiceId = (int) ($_GET['invoiceid'] ?? 0);
if ($invoiceId <= 0) {
    exit('Missing invoice');
}

$systemUrl = rtrim($gatewayParams['systemurl'] ?? '', '/');
if ($systemUrl === '' && defined('WHMCS_URL')) {
    $systemUrl = rtrim(WHMCS_URL, '/');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$paymentId = (string) ($_GET['paymentId'] ?? $_SESSION['gardeshpay_payment_' . $invoiceId] ?? '');
if ($paymentId === '') {
    exit('Missing paymentId');
}

try {
    $client = new GardeshPayClient(
        $gatewayParams['apiKey'],
        $gatewayParams['hmacSecret'],
        $gatewayParams['baseUrl']
    );
    $verified = $client->verifyPayment($paymentId);
    if (($verified['status'] ?? '') !== 'SUCCEEDED') {
        header('Location: ' . $systemUrl . '/viewinvoice.php?id=' . $invoiceId . '&paymentfailed=true');
        exit;
    }

    checkCbTransID($paymentId);
    addInvoicePayment($invoiceId, $paymentId, '', 0, 'gardeshpay');
    logTransaction($gatewayParams['name'], $verified, 'Success');

    unset($_SESSION['gardeshpay_payment_' . $invoiceId]);

    header('Location: ' . $systemUrl . '/viewinvoice.php?id=' . $invoiceId . '&paymentsuccess=true');
    exit;
} catch (Throwable $e) {
    logTransaction($gatewayParams['name'], ['error' => $e->getMessage(), 'paymentId' => $paymentId], 'Failure');
    header('Location: ' . $systemUrl . '/viewinvoice.php?id=' . $invoiceId . '&paymentfailed=true');
    exit;
}