<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Deferred;
use Lexide\Promise\Internal\FulfilledPromise;
use Lexide\Promise\Internal\RejectedPromise;
use Lexide\Promise\Promise;
use Lexide\Promise\PromiseInterface;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use function Lexide\Promise\all;

class FunctionAllTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testReturnsFulfilledPromiseWhenArrayValuesAreAllFulfillable()
    {
        $fulfilledPromise = $this->makePromise(FulfilledPromise::class);
        $values = [
            1,
            "foo",
            ["bar", "baz", "fiz"],
            false,
            $fulfilledPromise
        ];

        $promise = all($values);

        $fulfillCalled = false;
        $promise->then(function () use (&$fulfillCalled) {
            $fulfillCalled = true;
        });
        $this->assertTrue($fulfillCalled);
    }

    public function testReturnsRejectedPromiseWhenOneOrMoreItemsAreRejected()
    {
        $values = [
            1,
            "foo",
            new RejectedPromise(new \Exception(":(")), // using a real instance here is the least worst option
            false,
            $this->makePromise(FulfilledPromise::class)
        ];

        $promise = all($values);

        $rejectCalled = false;
        $promise->catch(function () use (&$rejectCalled) {
            $rejectCalled = true;
        });
        $this->assertTrue($rejectCalled);
    }

    public function testReturnsPendingPromiseWhenOneItemIsPending()
    {
        $values = [
            1,
            "foo",
            $this->makePromise(Promise::class),
            false,
            $this->makePromise(FulfilledPromise::class)
        ];

        $promise = all($values);

        $fulfillCalled = false;
        $rejectCalled = false;
        $promise->then(
            function () use (&$fulfillCalled) {
                $fulfillCalled = true;
            },
            function () use (&$rejectCalled) {
                $rejectCalled = true;
            }
        );
        $this->assertFalse($fulfillCalled);
        $this->assertFalse($rejectCalled);
    }

    public function testPromiseFulfillsWhenAllPendingItemsAreFulfilled()
    {
        // more least-worst solutions
        $deferred1 = new Deferred();
        $deferred2 = new Deferred();

        $allPromise = all([$deferred1->promise(), $deferred2->promise()]);
        $fulfillCalled = false;
        $allPromise->then(function () use (&$fulfillCalled) {
            $fulfillCalled = true;
        });
        $this->assertFalse($fulfillCalled);
        $deferred1->resolve(1);
        $this->assertFalse($fulfillCalled);
        $deferred2->resolve(2);
        $this->assertTrue($fulfillCalled);

    }

    public function testPromiseRejectsWhenOneItemIsRejected()
    {
        $deferred1 = new Deferred();
        $deferred2 = new Deferred();
        $deferred3 = new Deferred();

        $allPromise = all([$deferred1->promise(), $deferred2->promise(), $deferred3->promise()]);
        $rejectCalled = false;
        $allPromise->catch(function () use (&$rejectCalled) {
            $rejectCalled = true;
        });
        $this->assertFalse($rejectCalled);
        $deferred1->resolve(1);
        $this->assertFalse($rejectCalled);
        $deferred2->reject(new \Exception("foo"));
        $this->assertTrue($rejectCalled);
    }

    public function testCancelPropagatesToAllPendingItems()
    {
        $promises = [];
        for ($i = 0; $i < 4; ++$i) {
            $promise = \Mockery::mock(PromiseInterface::class);
            $promise->shouldReceive("then")->andReturnSelf();
            $promise->shouldReceive("cancel")->once();
            $promises[] = $promise;
        }

        $allPromise = all($promises);
        $allPromise->cancel();
    }

    // test all returns a promise that is fulfilled when passed an array of values or fulfilled promises
    // test all returns a promise that is rejected when passed an array which contains a rejected promise
    // test all returns a pending promise if at least one item is a pending promise
    // test all returns a promise that will fulfill when all item promises are fulfilled
    // test all returns a promise that will reject if one item promise is rejected
    // test all returns a promise that will cancel all item promises

    protected function makePromise(string $promiseClass, array $passThrough = ["then"]): PromiseInterface
    {
        /** @var PromiseInterface|MockInterface $promise */
        $promise = \Mockery::mock($promiseClass);
        foreach ($passThrough as $method) {
            $promise->shouldReceive($method)->passthru();
        }
        return $promise;
    }
}
