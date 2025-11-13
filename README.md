# Middleware Performance Benchmark

This project benchmarks the performance difference between PSR-15 recursive middleware and stackless flat iteration middleware.

[Benchmark Analysis & Findings](https://charron.dev/posts/hidden-cost-of-stack-depth)

## Overview

The benchmark compares two middleware execution patterns:

1. **PSR-15 Recursive Middleware**: Uses recursive calls, building up stack depth with each middleware layer
2. **Stackless Flat Iteration Middleware**: Uses flat iteration, splitting middleware into `before()` and `after()` phases to avoid deep recursion

## Project Structure

```
src/
├── StacklessMiddlewareInterface.php      # Interface for stackless middleware
├── StacklessMiddlewareChain.php          # Trait for executing stackless middleware
├── DateIntervalHandler.php               # Request handler that processes date intervals
├── RequestJsonValidatorMiddleware.php    # Validates request JSON (implements both patterns)
├── ResponseJsonValidatorMiddleware.php   # Validates response JSON (implements both patterns)
├── PSR15MiddlewareDispatcher.php        # PSR-15 recursive dispatcher
├── StacklessMiddlewareDispatcher.php    # Stackless flat iteration dispatcher
└── benchmark.php                         # Benchmark script
```

## Installation

```bash
composer install
```

## Running the Benchmark

```bash
php -d xdebug.mode=off src/benchmark.php
```

The benchmark:
- Tests with 5 different dates
- Runs 1,000 iterations per date (5,000 total requests)
- Compares performance metrics: time, memory, and speedup

## Results

The benchmark shows:
- **Time**: Average execution time per request
- **Memory**: Average memory usage per request
- **Speedup**: How many times faster stackless is compared to PSR-15

With only 2 middleware layers, the performance difference is modest. The real benefits become apparent with deeper middleware stacks (10+ layers), where recursive middleware shows exponential performance degradation.

## Middleware Implementation

Both middleware classes (`RequestJsonValidatorMiddleware` and `ResponseJsonValidatorMiddleware`) implement both interfaces:
- `Psr\Http\Server\MiddlewareInterface` (PSR-15)
- `Charron\MiddlewareBenchmark\StacklessMiddlewareInterface` (Stackless)

This allows the same middleware to work with both dispatcher types.

## Request Handler

The `DateIntervalHandler` processes requests with a JSON payload containing a `date` field (ISO format) and returns intervals:
- Original date
- +1 day
- +1 week
- +1 month
- +1 year

Example request:
```json
{
  "date": "2024-01-01T00:00:00Z"
}
```

Example response:
```json
{
  "original": "2024-01-01T00:00:00+00:00",
  "plus_1_day": "2024-01-02T00:00:00+00:00",
  "plus_1_week": "2024-01-08T00:00:00+00:00",
  "plus_1_month": "2024-02-01T00:00:00+00:00",
  "plus_1_year": "2025-01-01T00:00:00+00:00"
}
```

