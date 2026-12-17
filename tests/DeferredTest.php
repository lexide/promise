<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Deferred;
use Lexide\Promise\Promise;
use PHPUnit\Framework\TestCase;

class DeferredTest extends TestCase
{

    public function testInitialPromiseIsPending()
    {
        $deferred = new Deferred();
        $this->assertInstanceOf(Promise::class, $deferred->promise());
    }

    public function testFulfilledCallbackIsCalledOnResolve()
    {
        $fulfilledCalled = false;
        $value = 1234;

        $deferred = new Deferred();
        $deferred->promise()->then(function ($promiseValue) use ($value, &$fulfilledCalled) {
            $fulfilledCalled = true;
            $this->assertSame($value, $promiseValue);
            return $promiseValue;
        });

        $this->assertFalse($fulfilledCalled);
        $deferred->resolve($value);
        $this->assertTrue($fulfilledCalled);
    }

    public function testRejectedCallbackIsCalledOnReject()
    {
        $rejectedCalled = false;
        $e = new \Exception("foo");

        $deferred = new Deferred();
        $deferred->promise()->catch(function ($reason) use ($e, &$rejectedCalled) {
            $rejectedCalled = true;
            $this->assertSame($e, $reason);
            throw $reason;
        });

        $this->assertFalse($rejectedCalled);
        $deferred->reject($e);
        $this->assertTrue($rejectedCalled);
    }

    public function testCancellerIsCalledWhenPendingPromiseIsCancelled()
    {
        $cancellerCalled = false;
        $canceller = function () use (&$cancellerCalled) {
            $cancellerCalled = true;
        };

        $deferred = new Deferred($canceller);

        $this->assertFalse($cancellerCalled);
        $deferred->promise()->cancel();
        $this->assertTrue($cancellerCalled);
    }

    public function testCancellerIsNotCalledWhenAFulfilledPromiseIsCancelled()
    {
        $cancellerCalled = false;
        $canceller = function () use (&$cancellerCalled) {
            $cancellerCalled = true;
        };

        $deferred = new Deferred($canceller);

        $this->assertFalse($cancellerCalled);
        $promise = $deferred->promise();
        $deferred->resolve(1);
        $promise->cancel();
        $this->assertFalse($cancellerCalled);
    }

    public function testCancellerIsNotCalledWhenARejectedPromiseIsCancelled()
    {
        $cancellerCalled = false;
        $canceller = function () use (&$cancellerCalled) {
            $cancellerCalled = true;
        };

        $deferred = new Deferred($canceller);

        $this->assertFalse($cancellerCalled);
        $promise = $deferred->promise();
        $deferred->reject(new \Exception("foo"));
        $promise->cancel();
        $this->assertFalse($cancellerCalled);
    }

}
