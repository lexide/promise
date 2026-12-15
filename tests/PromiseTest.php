<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Promise;
use PHPUnit\Framework\TestCase;

class PromiseTest extends TestCase
{

    public function testResolverIsCalledOnConstruction()
    {
        $called = false;
        $resolver = function () use (&$called) {
            $called = true;
        };
        new Promise($resolver);
        $this->assertTrue($called);

    }

    public function testThenReturnsANewPromise()
    {
        $promise = new Promise(function () {});
        $this->assertNotSame($promise, $promise->then());
    }

    public function testThenPassesFulfilledValueToTheCorrectCallback()
    {
        $value = "foo";
        $resolver = null;
        $promise = new Promise(function ($resolve) use (&$resolver) {
            $resolver = $resolve;
        });
        $this->assertNotNull($resolver);
        $fulfillCalled = false;
        $rejectCalled = false;
        $promise->then(
            function ($result) use (&$fulfillCalled, $value) {
                $fulfillCalled = true;
                $this->assertSame($value, $result);
            },
            function () use (&$rejectCalled) {
                $rejectCalled = true;
            }
        );
        $this->assertFalse($fulfillCalled);
        $this->assertFalse($rejectCalled);
        $resolver($value);
        $this->assertTrue($fulfillCalled);
        $this->assertFalse($rejectCalled);
    }

    public function testThenPassesRejectedValueToTheCorrectCallback()
    {
        $exception = new \Exception("foo");
        $rejecter = null;
        $promise = new Promise(function ($resolve, $reject) use (&$rejecter) {
            $rejecter = $reject;
        });
        $this->assertNotNull($rejecter);
        $fulfillCalled = false;
        $rejectCalled = false;
        $promise->then(
            function () use (&$fulfillCalled) {
                $fulfillCalled = true;
            },
            function ($reason) use (&$rejectCalled, $exception) {
                $rejectCalled = true;
                $this->assertSame($exception, $reason);
            }
        );
        $this->assertFalse($fulfillCalled);
        $this->assertFalse($rejectCalled);
        $rejecter($exception);
        $this->assertFalse($fulfillCalled);
        $this->assertTrue($rejectCalled);
    }

    public function testThenPassesResolvedValuesToAllInterestedPromises()
    {
        $value = "foo";
        $resolver = null;
        $promise = new Promise(function ($resolve) use (&$resolver) {
            $resolver = $resolve;
        });
        $this->assertNotNull($resolver);

        $promiseCount = 4;
        $called = [];
        for ($i = 0; $i < $promiseCount; ++$i) {
            $promise->then(function ($result) use (&$called, $i, $value) {
                $called[$i] = true;
                $this->assertSame($value, $result);
            });
        }

        $resolver($value);
        for ($i = 0; $i < $promiseCount; ++$i) {
            $this->assertArrayHasKey($i, $called);
            $this->assertTrue($called[$i]);
        }

    }

    public function testCatchHandlesRejections()
    {
        $exception = new \Exception("foo");
        $rejecter = null;
        $promise = new Promise(function ($resolve, $reject) use (&$rejecter) {
            $rejecter = $reject;
        });
        $this->assertNotNull($rejecter);

        $called = false;
        $promise->catch(function ($reason) use (&$called, $exception) {
            $called = true;
            $this->assertSame($exception, $reason);
        });
        $this->assertFalse($called);
        $rejecter($exception);
        $this->assertTrue($called);
    }

    public function testFinallyRunsCallbackWithoutChangingPromiseState()
    {
        $value = "foo";
        $resolver = null;
        $promise = new Promise(function ($resolve) use (&$resolver) {
            $resolver = $resolve;
        });
        $this->assertNotNull($resolver);

        $finallyCalled = false;
        $resultCalled = false;
        $promise->finally(function () use (&$finallyCalled) {
            $finallyCalled = true;
        })->then(function ($result) use (&$resultCalled, $value) {
            $resultCalled = true;
            $this->assertSame($value, $result);
        });

        $this->assertFalse($finallyCalled);
        $this->assertFalse($resultCalled);
        $resolver($value);
        $this->assertTrue($finallyCalled);
        $this->assertTrue($resultCalled);
    }

    public function testFinallyCausesRejectionWhenCallbackThrows()
    {
        $exception = new \Exception("foo");
        $resolver = null;
        $promise = new Promise(function ($resolve) use (&$resolver) {
            $resolver = $resolve;
        });
        $this->assertNotNull($resolver);

        $finallyCalled = false;
        $rejectedCalled = false;
        $promise->finally(function () use (&$finallyCalled, $exception) {
            $finallyCalled = true;
            throw $exception;
        })->catch(function ($reason) use (&$rejectedCalled, $exception) {
            $rejectedCalled = true;
            $this->assertSame($exception, $reason);
        });

        $this->assertFalse($finallyCalled);
        $this->assertFalse($rejectedCalled);
        $resolver("blah");
        $this->assertTrue($finallyCalled);
        $this->assertTrue($rejectedCalled);
    }



}
