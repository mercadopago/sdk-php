<?php

namespace MercadoPago\Tests\Client\Unit\Order;

use MercadoPago\Client\Order\OrderClient;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\MPHttpClient;
use MercadoPago\Net\MPRequest;
use MercadoPago\Net\MPResponse;
use PHPUnit\Framework\TestCase;

/** Regression coverage for Orders fields that were lost during deserialization. */
final class OrderFieldParityTest extends TestCase
{
    private function client(array $body, ?MPRequest &$captured): OrderClient
    {
        MercadoPagoConfig::setAccessToken('offline-placeholder');
        $transport = $this->createMock(MPHttpClient::class);
        $transport->expects($this->once())->method('send')->willReturnCallback(
            function (MPRequest $request) use ($body, &$captured): MPResponse {
                $captured = $request;
                return new MPResponse(201, $body);
            }
        );
        return new OrderClient($transport);
    }

    public function testNewOrderFieldsSurviveDeserialization(): void
    {
        $splits = [
            ['receiver_id' => '123', 'receiver_type' => 'owner', 'amount' => '350.00', 'description' => 'Owner'],
            ['receiver_id' => 'partner-uuid', 'receiver_type' => 'partner', 'amount' => '150.00', 'description' => 'Partner'],
        ];
        $cash_outs = [['id' => 'CASH-123', 'amount' => '25.00', 'status' => 'processed']];
        $card = ['id' => 'CARD-123', 'first_six_digits' => '123456', 'last_four_digits' => '7890',
            'expiration_month' => 11, 'expiration_year' => 2030,
            'cardholder' => ['name' => 'Fixture', 'identification' => ['type' => 'DNI', 'number' => '12345678']]];
        $body = ['id' => 'ORD-123', 'splits' => $splits,
            'config' => ['split_rules' => ['amount_type' => 'fixed'], 'point' => ['terminal_id' => 'TERMINAL'],
                'qr' => ['external_pos_id' => 'POS'], 'location' => ['state_id' => 'STATE']],
            'shipment' => ['address' => ['country' => 'AR']],
            'transactions' => ['cash_outs' => $cash_outs, 'payments' => [[
                'id' => 'PAY-123', 'confirmed_amount' => '500.00', 'authorization_code' => '123456',
                'tip_amount' => '5.00', 'taxes_amount' => '10.00', 'card' => $card,
                'payment_method' => ['installment_amount' => '500.00'],
            ]]]];
        $captured = null;
        $order = $this->client($body, $captured)->get('ORD-123');

        $this->assertSame($splits, $order->splits);
        $this->assertSame($body['config']['split_rules'], $order->config->split_rules);
        $this->assertSame($body['config']['point'], $order->config->point);
        $this->assertSame($body['config']['qr'], $order->config->qr);
        $this->assertSame($body['config']['location'], $order->config->location);
        $this->assertSame('AR', $order->shipment->address->country);
        $this->assertSame($cash_outs, $order->transactions->cash_outs);
        $payment = $order->transactions->payments[0];
        $this->assertSame('500.00', $payment->confirmed_amount);
        $this->assertSame('123456', $payment->authorization_code);
        $this->assertSame('5.00', $payment->tip_amount);
        $this->assertSame('10.00', $payment->taxes_amount);
        $this->assertSame($card, $payment->card);
        $this->assertSame('500.00', $payment->payment_method->installment_amount);
        $this->assertSame($body, $order->getResponse()->getContent());
    }

    public function testCreateWithoutSplitDoesNotRequireReceiver(): void
    {
        $captured = null;
        $request = ['type' => 'online', 'total_amount' => '500.00'];
        $order = $this->client(['id' => 'ORD-123'], $captured)->create($request);

        $this->assertSame($request, json_decode($captured->getPayload(), true));
        $this->assertNull($order->splits);
    }

    public function testRefundContractsAreForwardedUnchanged(): void
    {
        $requests = [
            ['transactions' => [['id' => 'PAY-123', 'amount' => '25.00']]],
            ['splits' => [['receiver_id' => 'partner-uuid', 'amount' => '25.00']]],
            ['splits' => [['user_id' => 123, 'amount' => '25.00']]],
            null,
        ];
        foreach ($requests as $request) {
            $captured = null;
            $this->client(['id' => 'ORD-123'], $captured)->refund('ORD-123', $request);
            $this->assertSame('POST', $captured->getMethod());
            $this->assertSame('/v1/orders/ORD-123/refund', $captured->getUri());
            $this->assertSame($request === null ? null : json_encode($request), $captured->getPayload());
        }
    }
}
