<?php

declare(strict_types=1);

namespace Charron\MiddlewareBenchmark;

require_once __DIR__ . '/../vendor/autoload.php';

use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Benchmark comparing PSR-15 recursive middleware vs stackless flat iteration middleware.
 */
class Benchmark
{
    private ServerRequestFactory $requestFactory;
    private array $testDates;

    public function __construct()
    {
        $this->requestFactory = new ServerRequestFactory();
        $this->testDates = [
            '2024-01-01T00:00:00Z',
            '2024-06-15T12:30:45Z',
            '2024-12-31T23:59:59Z',
            '2025-03-20T08:15:30Z',
            '2025-07-04T16:45:00Z',
        ];
    }

    private function createRequest(string $date): ServerRequestInterface
    {
        $body = json_encode(['date' => $date]);
        $request = $this->requestFactory->createServerRequest('POST', '/api/date-intervals');
        $request = $request->withHeader('Content-Type', 'application/json');
        $request->getBody()->write($body);
        return $request;
    }

    public function benchmarkPSR15(int $iterations, int $depth): array
    {
        $handler = new DateIntervalHandler();
        $dispatcher = new PSR15MiddlewareDispatcher($handler);

        // Add middleware pairs up to the desired depth
        // Each pair consists of RequestJsonValidatorMiddleware and ResponseJsonValidatorMiddleware
        $pairs = (int) ceil($depth / 2);
        for ($i = 0; $i < $pairs; $i++) {
            $dispatcher->addMiddleware(new RequestJsonValidatorMiddleware());
            if ($i * 2 + 1 < $depth) {
                $dispatcher->addMiddleware(new ResponseJsonValidatorMiddleware());
            }
        }

        $times = [];
        $memoryUsages = [];
        $totalStartTime = microtime(true);

        foreach ($this->testDates as $date) {
            $request = $this->createRequest($date);

            for ($i = 0; $i < $iterations; $i++) {
                $memoryBefore = memory_get_usage();
                $callStart = microtime(true);

                $response = $dispatcher->handle($request);

                $callEnd = microtime(true);
                $memoryAfter = memory_get_usage();

                $times[] = ($callEnd - $callStart) * 1000; // Convert to milliseconds
                $memoryUsages[] = ($memoryBefore / 1024 / 1024); // Convert to MB
            }
        }

        $totalEndTime = microtime(true);
        $totalTime = $totalEndTime - $totalStartTime;

        return [
            'times' => $times,
            'memoryUsages' => $memoryUsages,
            'totalTime' => $totalTime,
            'iterations' => count($times),
            'depth' => $depth,
        ];
    }

    public function benchmarkStackless(int $iterations, int $depth): array
    {
        $handler = new DateIntervalHandler();
        $dispatcher = new StacklessMiddlewareDispatcher($handler);

        // Add middleware pairs up to the desired depth
        // Each pair consists of RequestJsonValidatorMiddleware and ResponseJsonValidatorMiddleware
        $pairs = (int) ceil($depth / 2);
        for ($i = 0; $i < $pairs; $i++) {
            $dispatcher->addMiddleware(new RequestJsonValidatorMiddleware());
            if ($i * 2 + 1 < $depth) {
                $dispatcher->addMiddleware(new ResponseJsonValidatorMiddleware());
            }
        }

        $times = [];
        $memoryUsages = [];
        $totalStartTime = microtime(true);

        foreach ($this->testDates as $date) {
            $request = $this->createRequest($date);

            for ($i = 0; $i < $iterations; $i++) {
                $memoryBefore = memory_get_usage();
                $callStart = microtime(true);

                $response = $dispatcher->handle($request);

                $callEnd = microtime(true);
                $memoryAfter = memory_get_usage();

                $times[] = ($callEnd - $callStart) * 1000; // Convert to milliseconds
                $memoryUsages[] = ($memoryBefore / 1024 / 1024); // Convert to MB
            }
        }

        $totalEndTime = microtime(true);
        $totalTime = $totalEndTime - $totalStartTime;

        return [
            'times' => $times,
            'memoryUsages' => $memoryUsages,
            'totalTime' => $totalTime,
            'iterations' => count($times),
            'depth' => $depth,
        ];
    }

    public function run(int $iterations = 1000, array $depths = [2, 10, 50, 100]): void
    {
        echo "Benchmarking Middleware Performance\n";
        echo "====================================\n\n";
        echo "Test Dates: " . count($this->testDates) . "\n";
        echo "Iterations per date: {$iterations}\n";
        echo "Total requests per depth: " . (count($this->testDates) * $iterations) . "\n";
        echo "Middleware Depths: " . implode(', ', $depths) . "\n\n";

        $allResults = [];

        foreach ($depths as $depth) {
            echo "\n" . str_repeat("=", 100) . "\n";
            echo "Testing with {$depth} middleware layers\n";
            echo str_repeat("=", 100) . "\n\n";

            echo "Running PSR-15 recursive middleware benchmark (depth {$depth})...\n";
            $psr15Results = $this->benchmarkPSR15($iterations, $depth);

            echo "Running Stackless flat iteration middleware benchmark (depth {$depth})...\n";
            $stacklessResults = $this->benchmarkStackless($iterations, $depth);

            $allResults[$depth] = [
                'psr15' => $psr15Results,
                'stackless' => $stacklessResults,
            ];

            $this->printResults("PSR-15 Recursive (Depth {$depth})", $psr15Results);
            $this->printResults("Stackless Flat Iteration (Depth {$depth})", $stacklessResults);
            $this->printComparison($psr15Results, $stacklessResults);
        }

        $this->printSummary($allResults);
    }

    private function printResults(string $name, array $results): void
    {
        $avgTime = array_sum($results['times']) / count($results['times']);
        $minTime = min($results['times']);
        $maxTime = max($results['times']);
        $avgMemory = array_sum($results['memoryUsages']) / count($results['memoryUsages']);
        $minMemory = min($results['memoryUsages']);
        $maxMemory = max($results['memoryUsages']);

        echo "\n=== {$name} ===\n";
        echo str_repeat("=", 80) . "\n";
        echo sprintf("%-20s %-15s %-15s %-15s\n", "Metric", "Avg", "Min", "Max");
        echo str_repeat("-", 80) . "\n";
        echo sprintf("%-20s %-15.6f %-15.6f %-15.6f\n", "Time (ms)", $avgTime, $minTime, $maxTime);
        echo sprintf("%-20s %-15.6f %-15.6f %-15.6f\n", "Memory (MB)", $avgMemory, $minMemory, $maxMemory);
        echo sprintf("%-20s %-15.6f\n", "Total Time (s)", $results['totalTime']);
        echo str_repeat("=", 80) . "\n";
    }

    private function printSummary(array $allResults): void
    {
        echo "\n\n" . str_repeat("=", 120) . "\n";
        echo "SUMMARY: Performance by Middleware Depth\n";
        echo str_repeat("=", 120) . "\n";
        echo sprintf("%-10s %-20s %-20s %-20s %-20s %-15s\n",
            "Depth",
            "PSR-15 Avg (ms)",
            "Stackless Avg (ms)",
            "Speedup",
            "Memory Saved",
            "% Time Saved"
        );
        echo str_repeat("-", 120) . "\n";

        foreach ($allResults as $depth => $results) {
            $psr15AvgTime = array_sum($results['psr15']['times']) / count($results['psr15']['times']);
            $stacklessAvgTime = array_sum($results['stackless']['times']) / count($results['stackless']['times']);

            $psr15AvgMemory = array_sum($results['psr15']['memoryUsages']) / count($results['psr15']['memoryUsages']);
            $stacklessAvgMemory = array_sum($results['stackless']['memoryUsages']) / count($results['stackless']['memoryUsages']);

            $speedup = $psr15AvgTime / $stacklessAvgTime;
            $timeSaved = (($psr15AvgTime - $stacklessAvgTime) / $psr15AvgTime) * 100;
            $memorySaved = $psr15AvgMemory - $stacklessAvgMemory;

            echo sprintf(
                "%-10d %-20.6f %-20.6f %-20.2fx %-20.6f %-14.2f%%\n",
                $depth,
                $psr15AvgTime,
                $stacklessAvgTime,
                $speedup,
                $memorySaved,
                $timeSaved
            );
        }

        echo str_repeat("=", 120) . "\n";
    }

    private function printComparison(array $psr15Results, array $stacklessResults): void
    {
        $psr15AvgTime = array_sum($psr15Results['times']) / count($psr15Results['times']);
        $stacklessAvgTime = array_sum($stacklessResults['times']) / count($stacklessResults['times']);

        $psr15AvgMemory = array_sum($psr15Results['memoryUsages']) / count($psr15Results['memoryUsages']);
        $stacklessAvgMemory = array_sum($stacklessResults['memoryUsages']) / count($stacklessResults['memoryUsages']);

        $timeImprovement = (($psr15AvgTime - $stacklessAvgTime) / $psr15AvgTime) * 100;
        $memoryImprovement = (($psr15AvgMemory - $stacklessAvgMemory) / $psr15AvgMemory) * 100;
        $speedup = $psr15AvgTime / $stacklessAvgTime;

        echo "\n=== Performance Comparison ===\n";
        echo str_repeat("=", 80) . "\n";
        echo sprintf("%-30s %-20s %-20s %-10s\n", "Metric", "PSR-15", "Stackless", "Improvement");
        echo str_repeat("-", 80) . "\n";
        echo sprintf("%-30s %-20.6f %-20.6f %-9.2f%%\n", "Avg Time (ms)", $psr15AvgTime, $stacklessAvgTime, $timeImprovement);
        echo sprintf("%-30s %-20.6f %-20.6f %-9.2f%%\n", "Avg Memory (MB)", $psr15AvgMemory, $stacklessAvgMemory, $memoryImprovement);
        echo sprintf("%-30s %-20s %-20s %-10.2fx\n", "Speedup", "", "", $speedup);
        echo str_repeat("=", 80) . "\n";
    }
}

// Run benchmark
$benchmark = new Benchmark();
$benchmark->run(1000, [2, 10, 50, 100]);

