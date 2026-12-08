<?php

namespace MercadoPago\Tests\Client\Unit\Payment;

use MercadoPago\Net\MPHttpClient;
use MercadoPago\Net\MPRequest;
use MercadoPago\Net\MPResponse;

/**
 * Test double that records the last MPRequest and returns a canned response.
 */
final class FakeCapturingHttpClient implements MPHttpClient
{
    private ?MPRequest $last_request = null;
    private ?array $content = null;

    public function respondWith(?array $content): void
    {
        $this->content = $content;
    }

    public function lastRequest(): MPRequest
    {
        return $this->last_request;
    }

    public function send(MPRequest $request): MPResponse
    {
        $this->last_request = $request;
        return new MPResponse(200, $this->content);
    }
}
