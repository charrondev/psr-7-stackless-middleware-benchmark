<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 compliant middleware dispatcher that uses recursive calls.
 */
class PSR15MiddlewareDispatcher implements RequestHandlerInterface
{
    /** @var array<MiddlewareInterface> */
    private array $middleware = [];
    private RequestHandlerInterface $handler;

    public function __construct(RequestHandlerInterface $handler)
    {
        $this->handler = $handler;
    }

    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (empty($this->middleware)) {
            return $this->handler->handle($request);
        }

        // Create a new handler that processes the remaining middleware recursively
        $nextHandler = new self($this->handler);
        foreach (array_slice($this->middleware, 1) as $middleware) {
            $nextHandler->addMiddleware($middleware);
        }

        // Call the first middleware, which will recursively call the next
        return $this->middleware[0]->process($request, $nextHandler);
    }
}

