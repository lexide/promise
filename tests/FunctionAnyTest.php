<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Deferred;
use Lexide\Promise\Exception\CompositeException;
use Lexide\Promise\Exception\PromiseException;
use Lexide\Promise\Internal\RejectedPromise;
use Lexide\Promise\PromiseInterface;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use function Lexide\Promise\any;

class FunctionAnyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testFulfillsWithTheFirstFulfilledValue()
    {
        $first = "foo";
        $promise = any([$first, "bar", "baz"]);

        $fulfillCalled = false;
        $promise->then(function ($value) use (&$fulfillCalled, $first) {
            $fulfillCalled = true;
            $this->assertSame($first, $value);
        });
        $this->assertTrue($fulfillCalled);
    }

    public function testFulfillsWithTheFirstFulfilledPromise()
    {
        $deferred1 = new Deferred();
        $deferred2 = new Deferred();
        $deferred3 = new Deferred();

        $anyPromise = any([$deferred1->promise(), $deferred2->promise(), $deferred3->promise()]);

        $fulfillCalled = false;
        $result = 123;
        $anyPromise->then(function ($value) use (&$fulfillCalled, $result) {
            $fulfillCalled = true;
            $this->assertSame($result, $value);
        });
        $this->assertFalse($fulfillCalled);
        $deferred3->resolve($result);
        $this->assertTrue($fulfillCalled);

    }

    public function testRejectsIfAllItemsAlreadyRejected()
    {
        $promises = [];
        $codes = [];
        for ($i = 1; $i <= 4; ++$i) {
            $promises[] = new RejectedPromise(new \Exception(code: $i));
            $codes[] = $i;
        }

        $anyPromise = any($promises);
        $rejectedCalled = false;
        $anyPromise->catch(function ($reason) use (&$rejectedCalled, $codes) {
            $rejectedCalled = true;
            $this->assertInstanceOf(CompositeException::class, $reason);
            $reasonCodes = [];
            foreach ($reason->getThrowables() as $throwable) {
                $reasonCodes[] = $throwable->getCode();
            }
            sort($reasonCodes);
            $this->assertSame($codes, $reasonCodes);
        });
        $this->assertTrue($rejectedCalled);
    }

    public function testRejectsIfAllItemsReject()
    {
        $deferreds = [
            "foo" => new Deferred(),
            "bar" => new Deferred(),
            "baz" => new Deferred()
        ];

        $reasons = array_keys($deferreds);

        $anyPromise = any(array_map(fn($deferred) => $deferred->promise(), $deferreds));

        $rejectedCalled = false;
        $anyPromise->catch(function ($reason) use (&$rejectedCalled, $reasons) {
            $rejectedCalled = true;
            $this->assertInstanceOf(CompositeException::class, $reason);
            $caughtReasons = [];
            foreach ($reason->getThrowables() as $throwable) {
                $caughtReasons[] = $throwable->getCode();
            }
            sort($caughtReasons);
            sort($reasons);
            $this->assertSame($reasons, $caughtReasons);
        });
        foreach ($deferreds as $reason => $deferred) {
            $this->assertFalse($rejectedCalled);
            $deferred->reject(new \Exception($reason));
        }
        $this->assertTrue($rejectedCalled);

    }

    public function testFulfillsIfAllButOneItemRejects()
    {
        $deferreds = [
            "foo" => new Deferred(),
            "bar" => new Deferred(),
            "baz" => new Deferred(),
            123 => new Deferred()
        ];

        $anyPromise = any(array_map(fn($deferred) => $deferred->promise(), $deferreds));

        $fulfillCalled = false;
        $rejectedCalled = false;
        $anyPromise->then(
            function () use (&$fulfillCalled) {
                $fulfillCalled = true;
            },
            function () use (&$rejectedCalled) {
                $rejectedCalled = true;
            }
        );

        $this->assertFalse($fulfillCalled);

        foreach ($deferreds as $value => $deferred) {
            if (is_string($value)) {
                $deferred->reject(new \Exception($value));
                $this->assertFalse($fulfillCalled);
            } else {
                $deferred->resolve($value);
                $this->assertTrue($fulfillCalled);
            }
        }

        $this->assertFalse($rejectedCalled);

    }

    public function testRejectsOnEmptyValueArray()
    {
        any([])->catch(function ($e) {
            $this->assertInstanceOf(PromiseException::class, $e);
            $this->assertMatchesRegularExpression("/no items/i", $e->getMessage());
        });
    }

    public function testCancelPropagatesToAllItems()
    {
        $promises = [];
        for ($i = 0; $i < 4; ++$i) {
            $promise = \Mockery::mock(PromiseInterface::class);
            $promise->shouldReceive("then")->andReturnSelf();
            $promise->shouldReceive("cancel")->once();
            $promises[] = $promise;
        }

        $allPromise = any($promises);
        $allPromise->cancel();
    }

}
