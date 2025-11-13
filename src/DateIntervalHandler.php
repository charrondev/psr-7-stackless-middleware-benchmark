<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Response;

/**
 * Request handler that processes date intervals.
 * Takes a JSON payload with a "date" property (ISO format) and returns
 * intervals: +1 day, +1 week, +1 month, +1 year.
 */
class DateIntervalHandler implements RequestHandlerInterface
{
    private ResponseFactory $responseFactory;

    public function __construct()
    {
        $this->responseFactory = new ResponseFactory();
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = (string) $request->getBody();
        $data = json_decode($body, true);

        if (!isset($data['date']) || !is_string($data['date'])) {
            $response = $this->responseFactory->createResponse(400);
            $response->getBody()->write(json_encode(['error' => 'Invalid date parameter']));
            return $response->withHeader('Content-Type', 'application/json');
        }

        try {
            $date = new \DateTime($data['date']);
        } catch (\Exception $e) {
            $response = $this->responseFactory->createResponse(400);
            $response->getBody()->write(json_encode(['error' => 'Invalid date format']));
            return $response->withHeader('Content-Type', 'application/json');
        }

        $intervals = [
            'original' => $date->format('c'),
            'plus_1_day' => (clone $date)->modify('+1 day')->format('c'),
            'plus_1_week' => (clone $date)->modify('+1 week')->format('c'),
            'plus_1_month' => (clone $date)->modify('+1 month')->format('c'),
            'plus_1_year' => (clone $date)->modify('+1 year')->format('c'),
        ];

        $response = $this->responseFactory->createResponse(200);
        $response->getBody()->write(json_encode($intervals));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

