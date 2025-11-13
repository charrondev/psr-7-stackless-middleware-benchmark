<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Charron\MiddlewareBenchmark\StacklessMiddlewareInterface;

/**
 * Middleware that validates response body is valid JSON if content-type is application/json.
 * Implements both PSR-15 MiddlewareInterface and StacklessMiddlewareInterface.
 */
class ResponseJsonValidatorMiddleware implements MiddlewareInterface, StacklessMiddlewareInterface
{
    private ResponseFactory $responseFactory;

    public function __construct()
    {
        $this->responseFactory = new ResponseFactory();
    }

    // PSR-15 Implementation
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $response = $handler->handle($request);

        $contentType = $response->getHeaderLine('Content-Type');

        if (str_starts_with($contentType, 'application/json')) {
            $body = (string) $response->getBody();
            json_decode($body);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $errorResponse = $this->responseFactory->createResponse(500);
                $errorResponse->getBody()->write(json_encode([
                    'error' => 'Invalid JSON in response body',
                    'json_error' => json_last_error_msg()
                ]));
                return $errorResponse->withHeader('Content-Type', 'application/json');
            }
        }

        return $response;
    }

    // StacklessMiddlewareInterface Implementation
    public function before(ServerRequestInterface $request): ServerRequestInterface|ResponseInterface
    {
        // No modification needed for request
        return $request;
    }

    public function after(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $contentType = $response->getHeaderLine('Content-Type');

        if (str_starts_with($contentType, 'application/json')) {
            $body = (string) $response->getBody();
            json_decode($body);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $errorResponse = $this->responseFactory->createResponse(500);
                $errorResponse->getBody()->write(json_encode([
                    'error' => 'Invalid JSON in response body',
                    'json_error' => json_last_error_msg()
                ]));
                return $errorResponse->withHeader('Content-Type', 'application/json');
            }
        }

        return $response;
    }

    public function resetState(): void
    {
        // No state to reset
    }
}

