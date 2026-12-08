<?php

namespace Examples\Payment;

// Step 1: Require the Composer library
require_once '../../vendor/autoload.php';

use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

/**
 * Credential on file, scenario 1 of 3: customer-initiated transaction (CIT) that stores the card.
 *
 * The payer is present and authorizes storing the card for future charges.
 * Save the payment ID and the card-network identifiers returned in
 * `expanded.gateway.reference`; every later merchant-initiated charge must resend them
 * (see CreateCredentialOnFileRecurring.php and CreateCredentialOnFileUnscheduled.php).
 *
 * The identifiers are only returned when the request sends the header
 * `X-Expand-Response-Nodes: gateway.reference`.
 */

// Step 2: Set the production or sandbox access token
MercadoPagoConfig::setAccessToken('<ACCESS_TOKEN>');
MercadoPagoConfig::setRuntimeEnviroment(MercadoPagoConfig::LOCAL);

// Step 3: Initialize the API client
$client = new PaymentClient();

try {
    // Step 4: Build the first charge. first_transaction=true and storage=store register the credential.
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
                "first_transaction" => true,
                "storage" => "store",
                "transaction_initiator" => "customer",
                // Subscription fields apply when the stored card will be used for recurring charges.
                "subscription_id" => "<SUBSCRIPTION_ID>",
                "subscription_sequence" => ["number" => 1, "total" => 12],
                "invoice_period" => ["period" => 1, "type" => "monthly"],
                "billing_date" => "2026-01-25",
            ],
        ],
    ];

    // Step 5: Send a unique idempotency key and ask for the gateway reference node.
    // Since 3.18.0 the name => value format is also accepted:
    // ["X-Idempotency-Key" => "...", "X-Expand-Response-Nodes" => "gateway.reference"]
    $request_options = new RequestOptions();
    $request_options->setCustomHeaders([
        "X-Idempotency-Key: <SOME_UNIQUE_VALUE>",
        "X-Expand-Response-Nodes: gateway.reference",
    ]);

    // Step 6: Create the payment
    $payment = $client->create($request, $request_options);
    echo "Payment ID: " . $payment->id . "\n";
    echo "Status: " . $payment->status . "\n";

    // Step 7: Persist the values to resend in every following charge of this chain.
    // network_transaction_link_id is returned by Mastercard only; it is null for Visa.
    $reference = $payment->expanded->gateway->reference ?? null;
    $network_data = ["transaction_id" => $reference->network_transaction_id ?? null];
    if (!empty($reference->network_transaction_link_id)) {
        $network_data["transaction_link_id"] = $reference->network_transaction_link_id;
    }
    echo "Store for next charges -> reference.id: " . $payment->id
        . ", network_data: " . json_encode($network_data) . "\n";

    // Step 8: Handle exceptions
} catch (MPApiException $e) {
    echo "Status code: " . $e->getApiResponse()->getStatusCode() . "\n";
    echo "Content: ";
    var_dump($e->getApiResponse()->getContent());
    echo "\n";
} catch (\Exception $e) {
    echo $e->getMessage();
}
