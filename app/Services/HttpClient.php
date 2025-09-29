<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use Hypervel\Support\Facades\Log;

class HttpClient
{
    protected Client $client;
    protected array $options = [];
    protected $content;
    protected string $format = 'json';
    protected bool $hasError = false;
    protected mixed $response;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? (new \Hyperf\Guzzle\ClientFactory(app()))->create();
    }

    public static function new(): self
    {
        return new static();
    }
    public function asJson(): self
    {
        $this->bodyFormat('json')->contentType('application/json');
        return $this;
    }

    public function asForm(): self
    {
        $this->bodyFormat('form_params')->contentType('application/x-www-form-urlencoded');
        return $this;
    }

    public function asPdf(): self
    {
        return $this->contentType('application/pdf')->accept('application/pdf')->bodyFormat('body');
    }

    public function accept(string $acceptHeader): self
    {
        $this->options['headers']['Accept'] = $acceptHeader;
        return $this;
    }

    public  function withHeaders(array $headers): self
    {
        $this->options['headers'] =  array_merge($this->options['headers'] ?? [], $headers);
        return $this;
    }

    public function withBody(string $content): self
    {
        $this->content = $content;
        return $this->bodyFormat('body')->contentType('application/json');
    }

    public function post(string $url, array $payload): self
    {
        $request = new Request('POST', $url);
        $data = array_merge([$this->format => $payload], $this->options);
        if ($this->content !== null) {
            $data['body'] = $this->content;
        }

        try {
            $this->response = $this->client->send($request, $data);
        } catch (ClientException $e) {
            $this->response = $e->getResponse();
        }
        return $this;
    }

    public function postAsync(string $url, array $payload): PromiseInterface
    {
        $request = new Request('POST', $url);
        $data = array_merge([$this->format => $payload], $this->options);

        if ($this->content !== null) {
            $data['body'] = $this->content;
        }

        return $this->client->sendAsync($request, $data)
            ->then(
                function ($response) {
                    $this->response = $response;
                    return $response;
                },
                function ($exception) {
                    $this->hasError = true;
                    return $exception->getResponse();
                }
            );
    }

    public function get(string $url, array $query = []): self
    {
        $request = new Request('GET', $url);
        $data = array_merge(['query' => $query], $this->options);

        try {
            $this->response = $this->client->send($request, $data);
        } catch (ClientException $e) {
            $this->response = $e->getResponse();
        }
        return $this;
    }

    public function failed(): bool
    {
        return $this->hasError || ($this->response !== null && !$this->ok());
    }

    public function getBody(): ?string
    {
        return $this->response?->getBody()->getContents();
    }

    public function getJson(): ?array
    {
        $result = json_decode($this->getBody(), true);
        return $result;
    }

    public function getStatusCode(): ?int
    {
        return $this->response?->getStatusCode();
    }

    public function ok(): bool
    {
        return $this->getStatusCode() >= 200 && $this->getStatusCode() < 300;
    }

    protected function contentType(string $contentType): self
    {
        $this->options['headers']['Content-Type'] = $contentType;
        return $this;
    }

    protected function bodyFormat(string $format): self
    {
        $this->format = $format;
        return $this;
    }
}
