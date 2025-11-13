<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Stackless middleware dispatcher that uses flat iteration.
 */
class StacklessMiddlewareDispatcher implements RequestHandlerInterface
{
    use StacklessMiddlewareChain;

    private RequestHandlerInterface $handler;

    public function __construct(RequestHandlerInterface $handler)
    {
        $this->handler = $handler;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->handleWithMiddleware($request, $this->handler);
    }
}

