<?php

namespace MercadoPago\Resources\Payment;

/**
 * Location informed at the point of interaction, used for tax classification by state or province.
 *
 * Nested within {@see PointOfInteraction}. Optional: the API returns it only when it is set.
 */
class Location
{
    /** State or province identifier (e.g. "AR-B", "MX-DIF"). */
    public ?string $state_id;

    /** Origin of the state: "collector", "payer", "store" or "shipment". */
    public ?string $source;
}
