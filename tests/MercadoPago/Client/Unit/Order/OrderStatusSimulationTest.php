<?php

namespace MercadoPago\Tests\Client\Unit\Order;

use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Order\OrderClient;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\HttpRequest;
use MercadoPago\Net\MPDefaultHttpClient;
use MercadoPago\Net\MPResponse;
use MercadoPago\Tests\Client\Unit\Base\BaseClient;

/**
 * Offline transport coverage for Point order status simulation.
 */
final class OrderStatusSimulationTest extends BaseClient
{
    public function testSimulateStatus(): void
    {
        $captured_options = [];
        $mock_http_request = $this->getMockBuilder(HttpRequest::class)
            ->disableOriginalConstructor()
            ->getMock();
        $mock_http_request->expects($this->once())
            ->method('setOptionArray')
            ->with($this->callback(function (array $options) use (&$captured_options): bool {
                $captured_options = $options;
                return true;
            }));
        $mock_http_request->expects($this->once())->method('execute')->willReturn('');
        $mock_http_request->method('getInfo')->willReturnCallback(
            fn($option) => $option === CURLINFO_HTTP_CODE ? 204 : null
        );
        $mock_http_request->expects($this->once())->method('close');

        MercadoPagoConfig::setHttpClient(new MPDefaultHttpClient($mock_http_request));
        $client = new OrderClient();
        $idempotency_header = 'X-Idempotency-Key: point-simulation-key';
        $request_options = new RequestOptions();
        $request_options->setCustomHeaders([$idempotency_header]);
        $order_id = 'point/order 42';
        $request = [
            'status' => 'processed',
            'status_detail' => 'accredited',
            'payment_method_id' => 'visa',
            'payment_method_type' => 'credit_card',
            'installments' => 1,
        ];

        $response = $client->simulateStatus($order_id, $request, $request_options);

        $this->assertSame('POST', $captured_options[CURLOPT_CUSTOMREQUEST]);
        $this->assertSame(
            '/v1/orders/' . rawurlencode($order_id) . '/events',
            parse_url($captured_options[CURLOPT_URL], PHP_URL_PATH)
        );
        $this->assertNull(parse_url($captured_options[CURLOPT_URL], PHP_URL_QUERY));
        $this->assertSame(json_encode($request), $captured_options[CURLOPT_POSTFIELDS]);
        $this->assertSame($request, json_decode($captured_options[CURLOPT_POSTFIELDS], true));
        $this->assertContains($idempotency_header, $captured_options[CURLOPT_HTTPHEADER]);
        $this->assertInstanceOf(MPResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
        $this->assertNull($response->getContent());
    }

    public function testSimulateStatusForEncodedOrderIdWithEmptyResponse(): void
    {
        $captured_options = [];
        $http_request = $this->getMockBuilder(HttpRequest::class)
            ->disableOriginalConstructor()
            ->getMock();
        $http_request->expects($this->once())
            ->method('setOptionArray')
            ->with($this->callback(function (array $options) use (&$captured_options): bool {
                $captured_options = $options;
                return true;
            }));
        $http_request->expects($this->once())->method('execute')->willReturn('');
        $http_request->method('getInfo')->with(CURLINFO_HTTP_CODE)->willReturn(204);
        $http_request->expects($this->once())->method('close');

        MercadoPagoConfig::setHttpClient(new MPDefaultHttpClient($http_request));
        $client = new OrderClient();
        $idempotency_header = 'X-Idempotency-Key: point-events-test';
        $request_options = new RequestOptions();
        $request_options->setCustomHeaders([$idempotency_header]);
        $payload = [
            'status' => 'processed',
            'status_detail' => 'accredited',
            'payment_method_id' => 'visa',
            'payment_method_type' => 'credit_card',
            'installments' => 1,
        ];

        $response = $client->simulateStatus('ORD/ 123', $payload, $request_options);

        $this->assertSame('POST', $captured_options[CURLOPT_CUSTOMREQUEST]);
        $this->assertSame('/v1/orders/ORD%2F%20123/events', parse_url($captured_options[CURLOPT_URL], PHP_URL_PATH));
        $this->assertNull(parse_url($captured_options[CURLOPT_URL], PHP_URL_QUERY));
        $this->assertSame(json_encode($payload), $captured_options[CURLOPT_POSTFIELDS]);
        $this->assertContains($idempotency_header, $captured_options[CURLOPT_HTTPHEADER]);
        $this->assertInstanceOf(MPResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
        $this->assertNull($response->getContent());
    }
}
