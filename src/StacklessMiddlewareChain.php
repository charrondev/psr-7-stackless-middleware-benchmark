<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Trait for executing stackless middleware with flat iteration (no recursion).
 */
trait StacklessMiddlewareChain
{
    /** @var array<StacklessMiddlewareInterface> Normal middleware - executes with flat iteration (no recursion) */
    protected array $middleware = [];

    /**
     * Add a middleware to the stack.
     *
     * @param StacklessMiddlewareInterface $middleware The middleware to add.
     */
    public function addMiddleware(StacklessMiddlewareInterface $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    /**
     * Execute the request with all the middleware.
     *
     * Normal middleware executes with flat iteration (no recursion, minimal stack depth).
     * The request handler executes once (possibly through legacy recursive middleware).
     *
     * @param ServerRequestInterface $request The request to execute.
     * @param RequestHandlerInterface $handler The request handler to use to execute the request.
     * @return ResponseInterface The response.
     */
    public function handleWithMiddleware(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $executedMiddleware = [];
        $response = null;

        try {
            // Phase 1: Execute before() on all normal middleware with flat iteration
            foreach ($this->middleware as $middleware) {
                $result = $middleware->before($request);
                $executedMiddleware[] = $middleware;

                if ($result instanceof ResponseInterface) {
                    // Middleware short-circuited with a response
                    $response = $result;
                    break;
                }

                // Continue with modified request
                $request = $result;
            }

            // Phase 2: Execute request handler (possibly through legacy middleware)
            if ($response === null) {
                $response = $handler->handle($request);
            }

            // Phase 3: Execute after() on all normal middleware in reverse order (flat iteration)
            foreach (array_reverse($executedMiddleware) as $middleware) {
                $response = $middleware->after($request, $response);
            }

            return $response;
        } finally {
            // Reset state on all executed normal middleware
            foreach ($executedMiddleware as $middleware) {
                $middleware->resetState();
            }
        }
    }
}

