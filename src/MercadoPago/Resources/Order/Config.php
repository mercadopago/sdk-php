<?php

/** API version: 7d364c51-04c7-45e3-af61-f82423bcc39c */

namespace MercadoPago\Resources\Order;

use MercadoPago\Serialization\Mapper;

/**
 * Represents the configuration settings for a MercadoPago order.
 *
 * Groups payment method restrictions/defaults and online checkout behavior
 * such as redirect URLs and differential pricing.
 *
 * @see \MercadoPago\Resources\Order
 */
class Config
{
    /** Class mapper. */
    use Mapper;

    /** Text shown on the buyer's credit card statement. Approximately 10 characters max depending on the card issuer. */
    public ?string $statement_descriptor;

    /** Offline payment expiration duration in ISO 8601 format (e.g. "P1D" = 1 day). */
    public ?string $default_payment_due_date;

    /** Payment method restrictions, defaults, and installment settings. Maps to {@see PaymentMethodConfig}. */
    public array|object|null $payment_method;

    /** Online checkout configuration (redirect URLs, security). Maps to {@see OnlineConfig}. */
    public array|object|null $online;

    /** Split allocation rules, including amount_type (fixed or percentage). */
    public ?array $split_rules = null;

    /** Point configuration, including terminal_id and print_on_terminal. */
    public ?array $point = null;

    /** QR configuration, including external_pos_id and mode. */
    public ?array $qr = null;

    /** Location configuration, including state_id. */
    public ?array $location = null;

    private $map = [
        "payment_method" => "MercadoPago\Resources\Order\PaymentMethodConfig",
        "online" => "MercadoPago\Resources\Order\OnlineConfig",
    ];

    /**
     * Method responsible for getting map of entities.
     */
    public function getMap(): array
    {
        return $this->map;
    }
}
