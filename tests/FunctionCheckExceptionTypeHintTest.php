<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Exception\PromiseException;
use Lexide\Promise\PromiseInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Traversable;
use function Lexide\Promise\checkExceptionTypeHint;

class FunctionCheckExceptionTypeHintTest extends TestCase
{

    #[DataProvider("callableProvider")]
    public function testAcceptsCallable(mixed $callable)
    {
        $this->assertTrue(checkExceptionTypeHint($callable, new \Exception()));
    }

    #[DataProvider("exceptionTypeProvider")]
    public function testExceptionTypeCheck(
        callable $callable,
        ?\Throwable $validException = null,
        ?\Throwable $invalidException = null
    ) {
        if (!empty($validException)) {
            $this->assertTrue(checkExceptionTypeHint($callable, $validException));
        }
        if (!empty($invalidException)) {
            $this->assertFalse(checkExceptionTypeHint($callable, $invalidException));
        }
    }

    public static function callableProvider(): array
    {
        return [
            [[self::class, "callableProvider"]],
            [[new \Exception(), "getMessage"]],
            [fn() => null],
            [function () {}],
            ["gc_status"],
            [new class {
              public function __invoke() {}
            }]
        ];
    }

    public static function exceptionTypeProvider(): array
    {
        return [
            "untyped" => [
                function ($e) {},
                new \InvalidArgumentException()
            ],
            "simple exception type" => [
                function (\InvalidArgumentException $e) {},
                new \InvalidArgumentException(),
                new \Exception()
            ],
            "only check the first arg" => [
                function (\InvalidArgumentException $e, ?string $foo = null, ?int $bar = null) {},
                new \InvalidArgumentException()
            ],
            "union type" => [
                function (\InvalidArgumentException|PromiseException $e) {},
                new PromiseException(),
                new \RuntimeException()
            ],
            "intersection type" => [
                function (PromiseException&\Countable $e) {},
                new class extends PromiseException implements \Countable {
                    public function count(): int
                    {
                        return 0;
                    }
                },
                new PromiseException()
            ],
            "DNF type" => [
                function ((PromiseException&\Countable)|(\InvalidArgumentException&\IteratorAggregate) $e) {},
                new class extends \InvalidArgumentException implements \IteratorAggregate {
                    public function getIterator(): Traversable
                    {
                        return new \ArrayIterator([]);
                    }
                },
                new class extends PromiseException implements \IteratorAggregate {
                    public function getIterator(): Traversable
                    {
                        return new \ArrayIterator([]);
                    }
                }
            ]

        ];
    }

}
