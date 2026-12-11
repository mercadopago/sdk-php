<?php

namespace MercadoPago\Resources\Payment;

/**
 * Billing period of a recurring credential-on-file charge.
 *
 * Nested within {@see TransactionData} for recurring CREDENTIAL_ON_FILE payments.
 */
class InvoicePeriod
{
    /** Number of units in the billing cycle (e.g. 1 together with type "monthly"). */
    public ?int $period = null;

    /** Unit of the billing cycle (e.g. "monthly", "daily"). */
    public ?string $type = null;
}
