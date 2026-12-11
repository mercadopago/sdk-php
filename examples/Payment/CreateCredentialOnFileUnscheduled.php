<?php

namespace Examples\Payment;

// Step 1: Require the Composer library
require_once '../../vendor/autoload.php';

use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

/**
 * Credential on file, scenario 3 of 3: unscheduled merchant-initiated transaction (MIT).
 *
 * A charge triggered by an event (e.g. usage or top-up) rather than a fixed schedule, made
 * without the payer present, using the card stored in CreateCredentialOnFileCustomerInitiated.php.
 * It resends `reference.id` and `network_data` and carries no subscription fields.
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
    // Step 4: Build the unscheduled charge
    $request = [
        "transaction_amount" => 15,
        "token" => "<CARD_TOKEN>",
        "installments" => 1,
        "payment_method_id" => "master",
        "payer" => [
            "type" => "customer",
            "id" => "<CUSTOMER_ID>",
        ],
        "point_of_interaction" => [
            "type" => "CREDENTIAL_ON_FILE",
            "sub_type" => "unscheduled",
            // Optional: send only when your tax setup needs the state or province of the charge.
            // "location" => ["state_id" => "<STATE_ID>", "source" => "collector"],
            "transaction_data" => [
                "first_transaction" => false,
                "storage" => "stored",
                "transaction_initiator" => "merchant",
                "network_data" => $network_data,
                "reference" => ["id" => $first_payment_id],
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
