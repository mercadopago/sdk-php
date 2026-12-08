<?php

namespace MercadoPago\Client;

use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\HttpMethod;
use MercadoPago\Net\MPHttpClient;
use MercadoPago\Net\MPRequest;
use MercadoPago\Net\MPResponse;

/**
 * Abstract base class for all MercadoPago API client classes.
 *
 * Handles request assembly (headers, authentication, idempotency keys, tracking)
 * and delegates HTTP transport to the injected {@see MPHttpClient}.
 * Concrete clients (PaymentClient, CustomerClient, etc.) extend this class
 * and expose domain-specific methods (create, get, search, etc.).
 */
class MercadoPagoClient
{
    /**
     * @param MPHttpClient $http_client HTTP transport used to execute API requests.
     */
    public function __construct(protected MPHttpClient $http_client) {}

    /**
     * Assembles and sends an HTTP request to the MercadoPago API.
     *
     * Builds the full request (URI, headers, auth, idempotency key) and delegates
     * execution to the HTTP client. This is the central dispatch point used by
     * all concrete client methods.
     *
     * @param string              $uri             API path (e.g., "/v1/payments").
     * @param string              $method          HTTP verb — one of {@see HttpMethod} constants.
     * @param string|null         $payload         JSON-encoded request body.
     * @param array<string,mixed>|null $query_params Query-string parameters.
     * @param RequestOptions|null $request_options Per-request overrides (access token, custom headers, timeout).
     * @return MPResponse Parsed API response.
     * @throws \MercadoPago\Exceptions\MPApiException When the API returns a non-2xx status code.
     * @throws \Exception On transport-level errors.
     */
    protected function send(string $uri, string $method, ?string $payload = null, ?array $query_params = [], ?RequestOptions $request_options = null): MPResponse
    {
        return $this->http_client->send($this->buildRequest($uri, $method, $payload, $query_params, $request_options));
    }

    private function buildRequest(
        string $path,
        string $method,
        ?string $payload = null,
        ?array $query_params = [],
        ?RequestOptions $request_options = null
    ): MPRequest {
        $path = $this->formatUrlWithQueryParams($path, $query_params);
        $request = new MPRequest($path, $method, $payload, $this->addHeaders($method, $request_options), $this->addConnectionTimeout($request_options));
        if ($request_options !== null) {
            $request->setMaxRetries($request_options->getMaxRetries());
            $request->setRetryOn($request_options->getRetryOn());
            $request->setInitialDelayMs($request_options->getInitialDelayMs());
            $request->setMaxDelayMs($request_options->getMaxDelayMs());
            $request->setJitter($request_options->getJitter());
            $request->setOnRetry($request_options->getOnRetry());
        }
        return $request;
    }

    private function formatUrlWithQueryParams(string $url, ?array $query_params): string
    {
        if (!empty($query_params)) {
            $query_string = http_build_query($query_params);

            if (strpos($url, '?') !== false) {
                $url .= '&' . $query_string;
            } else {
                $url .= '?' . $query_string;
            }
        }
        return $url;
    }

    private function addHeaders(string $method, ?RequestOptions $request_options = null): array
    {
        $headers = [];
        $headers = $this->addCustomHeaders($headers, $request_options);
        $headers = $this->addTrackingHeaders($headers);
        $headers = $this->addDefaultHeaders($method, $headers, $request_options);
        return $headers;
    }

    private function addCustomHeaders(array $headers, ?RequestOptions $request_options = null): array
    {
        if (!is_null($request_options) && !is_null($request_options->getCustomHeaders())) {
            return array_merge($headers, $this->normalizeCustomHeaders($request_options->getCustomHeaders()));
        }
        return $headers;
    }

    /**
     * Converts custom headers into the "Name: value" lines the HTTP transport expects.
     *
     * Accepts list entries ("Name: value", passed through unchanged) and associative
     * entries (name => value), in any combination, preserving their order.
     *
     * @param array<int|string,string> $custom_headers
     * @return list<string>
     * @throws \InvalidArgumentException When an associative entry has an invalid name or a value with line breaks.
     */
    private function normalizeCustomHeaders(array $custom_headers): array
    {
        $lines = [];
        foreach ($custom_headers as $name => $value) {
            if (is_int($name)) {
                $lines[] = $value;
                continue;
            }
            $value = (string) $value;
            if (trim($name) === '' || preg_match('/[:\r\n]/', $name) || preg_match('/[\r\n]/', $value)) {
                throw new \InvalidArgumentException("Invalid custom header: names must be non-empty without ':' or line breaks, and values must not contain line breaks.");
            }
            $lines[] = trim($name) . ': ' . $value;
        }
        return $lines;
    }

    private function addDefaultHeaders(string $method, array $headers, ?RequestOptions $request_options = null): array
    {
        $default_headers = [
            'Accept: application/json',
            'Content-Type: application/json; charset=UTF-8',
            'Authorization: Bearer ' . $this->getAccessToken($request_options),
            'X-Product-Id: ' . MercadoPagoConfig::$PRODUCT_ID,
            'User-Agent: MercadoPago DX-PHP SDK/' . MercadoPagoConfig::$CURRENT_VERSION,
            'X-Tracking-Id: platform:' . PHP_MAJOR_VERSION . '|' . PHP_VERSION . ',type:SDK' . MercadoPagoConfig::$CURRENT_VERSION . ',so;',
        ];

        if ($this->shouldAddIdempotencyKey($method) && !$this->headerExists($headers, 'X-Idempotency-Key')) {
            array_push($default_headers, 'X-Idempotency-Key: ' . $this->getIdempotencyKey($request_options));
        }

        return array_merge($headers, $default_headers);
    }

    private function addTrackingHeaders(array $headers): array
    {
        $tracking_headers = [];
        if (!$this->headerExists($headers, 'X-Platform-Id') && !empty(MercadoPagoConfig::getPlatformId())) {
            array_push($tracking_headers, 'X-Platform-Id: ' . MercadoPagoConfig::getPlatformId());
        }

        if (!$this->headerExists($headers, 'X-Integrator-Id') && !empty(MercadoPagoConfig::getIntegratorId())) {
            array_push($tracking_headers, 'X-Integrator-Id: ' . MercadoPagoConfig::getIntegratorId());
        }

        if (!$this->headerExists($headers, 'X-Corporation-Id') && !empty(MercadoPagoConfig::getCorporationId())) {
            array_push($tracking_headers, 'X-Corporation-Id: ' . MercadoPagoConfig::getCorporationId());
        }

        return array_merge($headers, $tracking_headers);
    }

    private function headerExists(array $headers, string $header): bool
    {
        foreach ($headers as $h) {
            $headerName = trim(explode(':', $h, 2)[0]);
            if (strtolower($headerName) == strtolower($header)) {
                return true;
            }
        }
        return false;
    }

    private function getAccessToken(?RequestOptions $request_options = null): string
    {
        return $request_options?->getAccessToken() ?? MercadoPagoConfig::getAccessToken();
    }

    private function shouldAddIdempotencyKey(string $method): bool
    {
        return $method === HttpMethod::POST || $method === HttpMethod::PUT || $method === HttpMethod::PATCH;
    }

    /**
     * Generates the default idempotency key. A caller-provided X-Idempotency-Key
     * (in either custom header format) is detected by {@see headerExists()} on the
     * normalized headers, so this method is only reached when none was given.
     */
    private function getIdempotencyKey(?RequestOptions $request_options = null): string
    {
        return $this->generateUUID();
    }

    private function addConnectionTimeout(?RequestOptions $request_options = null): int
    {
        return ($request_options?->getConnectionTimeout() ?? 0) > 0
            ? $request_options->getConnectionTimeout()
            : MercadoPagoConfig::getConnectionTimeout();
    }


    private function generateUUID(): string
    {
        $data = random_bytes(16);

        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
