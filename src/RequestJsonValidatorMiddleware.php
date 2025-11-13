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
 * Middleware that validates request body is valid JSON if content-type is application/json.
 * Implements both PSR-15 MiddlewareInterface and StacklessMiddlewareInterface.
 */
class RequestJsonValidatorMiddleware implements MiddlewareInterface, StacklessMiddlewareInterface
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
        $contentType = $request->getHeaderLine('Content-Type');

        if (str_starts_with($contentType, 'application/json')) {
            $body = (string) $request->getBody();
            json_decode($body);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = $this->responseFactory->createResponse(400);
                $response->getBody()->write(json_encode([
                    'error' => 'Invalid JSON in request body',
                    'json_error' => json_last_error_msg()
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            }
        }

        return $handler->handle($request);
    }

    // StacklessMiddlewareInterface Implementation
    public function before(ServerRequestInterface $request): ServerRequestInterface|ResponseInterface
    {
        $contentType = $request->getHeaderLine('Content-Type');

        if (str_starts_with($contentType, 'application/json')) {
            $body = (string) $request->getBody();
            json_decode($body);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $response = $this->responseFactory->createResponse(400);
                $response->getBody()->write(json_encode([
                    'error' => 'Invalid JSON in request body',
                    'json_error' => json_last_error_msg()
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            }
        }

        return $request;
    }

    public function after(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        // No modification needed for response
        return $response;
    }

    public function resetState(): void
    {
    }
}

