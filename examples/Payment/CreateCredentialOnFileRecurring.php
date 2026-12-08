<?php

namespace Examples\Payment;

// Step 1: Require the Composer library
require_once '../../vendor/autoload.php';

use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

/**
 * Credential on file, scenario 2 of 3: recurring merchant-initiated transaction (MIT).
 *
 * A scheduled subscription charge made without the payer present, using the card stored in
 * CreateCredentialOnFileCustomerInitiated.php. Resend the first payment ID in `reference.id`
 * and the card-network identifiers in `network_data`.
 */

// Step 2: Set the production or sandbox access token
MercadoPagoConfig::setAccessToken('<ACCESS_TOKEN>');
MercadoPagoConfig::setRuntimeEnviroment(MercadoPagoConfig::LOCAL);

// Step 3: Initialize the API client
$client = new PaymentClient();

// Values saved from the customer-initiated charge (expanded.gateway.reference and payment ID).
$first_payment_id = "<FIRST_PAYMENT_ID>";
$network_data = [
    "transaction_id" => "<NETWORK_TRANSACTION_ID>",
    // Mastercard only; omit this key for Visa.
    "transaction_link_id" => "<NETWORK_TRANSACTION_LINK_ID>",
];

try {
    // Step 4: Build the recurring charge
    $request = [
        "transaction_amount" => 100,
        "token" => "<CARD_TOKEN>",
        "installments" => 1,
        "payment_method_id" => "master",
        "payer" => [
            "type" => "customer",
            "id" => "<CUSTOMER_ID>",
        ],
        "point_of_interaction" => [
            "type" => "CREDENTIAL_ON_FILE",
            "sub_type" => "recurring",
            "transaction_data" => [
                "first_transaction" => false,
                "storage" => "stored",
                "transaction_initiator" => "merchant",
                "network_data" => $network_data,
                "reference" => ["id" => $first_payment_id],
                "subscription_id" => "<SUBSCRIPTION_ID>",
                "subscription_sequence" => ["number" => 2, "total" => 12],
                "invoice_period" => ["period" => 1, "type" => "monthly"],
                "billing_date" => "2026-02-25",
            ],
        ],
    ];

    // Step 5: Send a new unique idempotency key and ask for the gateway reference node
    $request_options = new RequestOptions();
    $request_options->setCustomHeaders([
        "X-Idempotency-Key: <SOME_UNIQUE_VALUE>",
        "X-Expand-Response-Nodes: gateway.reference",
    ]);

    // Step 6: Create the payment
    $payment = $client->create($request, $request_options);
    echo "Payment ID: " . $payment->id . "\n";
    echo "Status: " . $payment->status . "\n";
    echo "Network transaction ID: " . ($payment->expanded->gateway->reference->network_transaction_id ?? "n/a") . "\n";

    // Step 7: Handle exceptions
} catch (MPApiException $e) {
    echo "Status code: " . $e->getApiResponse()->getStatusCode() . "\n";
    echo "Content: ";
    var_dump($e->getApiResponse()->getContent());
    echo "\n";
} catch (\Exception $e) {
    echo $e->getMessage();
}
