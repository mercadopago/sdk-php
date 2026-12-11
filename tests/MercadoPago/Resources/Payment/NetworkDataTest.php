<?php

namespace MercadoPago\Tests\Resources\Payment;

use MercadoPago\Resources\Payment\PointOfInteraction;
use MercadoPago\Resources\Payment\TransactionData;
use MercadoPago\Resources\Payment\ExpandedGatewayReference;
use PHPUnit\Framework\TestCase;

final class NetworkDataTest extends TestCase
{
    public function testNetworkDataIsMappedInsideTransactionData(): void
    {
        $transactionData = new TransactionData();
        $pointOfInteraction = new PointOfInteraction();

        $this->assertSame('MercadoPago\\Resources\\Payment\\NetworkData', $transactionData->getMap()['network_data']);
        $this->assertArrayNotHasKey('network_data', $pointOfInteraction->getMap());
    }

    public function testExpandedGatewayReferenceExposesFlatNetworkIds(): void
    {
        $this->assertTrue(property_exists(ExpandedGatewayReference::class, 'network_transaction_id'));
        $this->assertTrue(property_exists(ExpandedGatewayReference::class, 'network_transaction_link_id'));
        $this->assertFalse(property_exists(ExpandedGatewayReference::class, 'network_data'));
        $this->assertArrayNotHasKey('network_data', (new ExpandedGatewayReference())->getMap());
    }
}
