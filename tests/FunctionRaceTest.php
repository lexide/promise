<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Deferred;
use Lexide\Promise\Internal\RejectedPromise;
use Lexide\Promise\PromiseInterface;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use function Lexide\Promise\race;

class FunctionRaceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testFulfillsOnFirstInitialFulfilledItem()
    {
        $promise = \Mockery::mock(PromiseInterface::class);
        $promise->shouldReceive("then")->andReturnSelf();
        $promise->shouldReceive("finally")->andReturnSelf();

        $result = "foo";

        $racePromise = race([$promise, $promise, $promise, $result, $promise]);
        $fulfillCalled = false;
        $racePromise->then(function ($value) use (&$fulfillCalled, $result) {
            $fulfillCalled = true;
            $this->assertSame($result, $value);
        });
        $this->assertTrue($fulfillCalled);

    }

    public function testFulfillsOnFirstFulfilledItem()
    {
        $deferred1 = new Deferred();
        $deferred2 = new Deferred();
        $deferred3 = new Deferred();

        $result = "baz";

        $racePromise = race([$deferred1->promise(), $deferred2->promise(), $deferred3->promise()]);
        $fulfillCalled = false;
        $racePromise->then(function ($value) use (&$fulfillCalled, $result) {
            $fulfillCalled = true;
            $this->assertSame($result, $value);
        });
        $this->assertFalse($fulfillCalled);
        $deferred3->resolve($result);
        $this->assertTrue($fulfillCalled);
        $deferred1->resolve("foo");
        $deferred2->resolve("bar");
    }

    public function testRejectsForFirstInitialRejectedItem()
    {
        $promise = \Mockery::mock(PromiseInterface::class);
        $promise->shouldReceive("then")->andReturnSelf();
        $promise->shouldReceive("finally")->andReturnSelf();

        $message = "foo";
        $rejected = new RejectedPromise(new \Exception($message));

        $racePromise = race([$promise, $rejected, $promise, $promise, $promise]);
        $rejectedCalled = false;
        $racePromise->catch(function ($reason) use (&$rejectedCalled, $message) {
            $rejectedCalled = true;
            $this->assertSame($message, $reason->getMessage());
        });
        $this->assertTrue($rejectedCalled);
    }

    public function testRejectsOnFirstRejectedItem()
    {
        $deferred1 = new Deferred();
        $deferred2 = new Deferred();
        $deferred3 = new Deferred();

        $message = "bar";

        $racePromise = race([$deferred1->promise(), $deferred2->promise(), $deferred3->promise()]);
        $rejectedCalled = false;
        $racePromise->catch(function ($reason) use (&$rejectedCalled, $message) {
            $rejectedCalled = true;
            $this->assertSame($message, $reason->getMessage());
        });
        $this->assertFalse($rejectedCalled);
        $deferred2->reject(new \Exception($message));
        $this->assertTrue($rejectedCalled);
        $deferred1->reject(new \Exception("foo"));
        $deferred3->reject(new \Exception("baz"));
    }

    public function testNeverResolvesWhenPassedNoItems()
    {
        $resolved = false;
        $callback = function () use (&$resolved) {
            $resolved = true;
        };

        race([])->then($callback, $callback);
        $this->assertFalse($resolved);

    }

    public function testCancelPropagatesToAllItems()
    {
        $promises = [];
        for ($i = 0; $i < 4; ++$i) {
            $promise = \Mockery::mock(PromiseInterface::class);
            $promise->shouldReceive("then")->andReturnSelf();
            $promise->shouldReceive("finally")->andReturnSelf();
            $promise->shouldReceive("cancel")->once();
            $promises[] = $promise;
        }

        $allPromise = race($promises);
        $allPromise->cancel();
    }

}
