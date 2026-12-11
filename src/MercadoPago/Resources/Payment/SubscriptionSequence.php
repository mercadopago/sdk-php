<?php

namespace MercadoPago\Resources\Payment;

/**
 * Position of a credential-on-file charge within a subscription.
 *
 * Nested within {@see TransactionData} for recurring CREDENTIAL_ON_FILE payments.
 */
class SubscriptionSequence
{
    /** Current charge number in the subscription (e.g. 2 for the second charge). */
    public ?int $number = null;

    /** Total number of planned charges, or null when the subscription is open-ended. */
    public ?int $total = null;
}
