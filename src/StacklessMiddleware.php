<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Middleware interface that splits execution into before() and after() phases
 * to avoid recursive stack depth.
 */
interface StacklessMiddlewareInterface
{
    /**
     * Modify a request before it is executed.
     *
     * @param ServerRequestInterface $request The request.
     * @return ServerRequestInterface|ResponseInterface Return the modified request
     *         or a response to skip processing the rest of the request/middleware stack.
     */
    public function before(ServerRequestInterface $request): ServerRequestInterface|ResponseInterface;

    /**
     * Process the response after it is generated.
     *
     * @param ServerRequestInterface $request The original request.
     * @param ResponseInterface $response The response.
     * @return ResponseInterface The modified response.
     */
    public function after(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface;

    /**
     * Clean up state between requests.
     */
    public function resetState(): void;
}

