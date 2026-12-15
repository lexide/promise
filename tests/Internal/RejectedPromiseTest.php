<?php

namespace Lexide\Promise\Test\Internal;

use Lexide\Promise\Internal\FulfilledPromise;
use Lexide\Promise\Internal\RejectedPromise;
use Lexide\Promise\PromiseInterface;
use PHPUnit\Framework\TestCase;

class RejectedPromiseTest extends TestCase
{

    public function testThenDefaultsForNoRejectedCallback()
    {
        $promise = new RejectedPromise(new \Exception());
        $this->assertSame($promise, $promise->then());

    }

    public function testThenForwardsReasonToRejectedCallbackAndReturnsAFulfilledPromise()
    {
        $e = new \Exception("foo");
        $rejected = function ($reason) use ($e) {
            $this->assertSame($e, $reason);
        };

        $promise = new RejectedPromise($e);
        $result = $promise->then(onRejected: $rejected);

        $this->assertInstanceOf(FulfilledPromise::class, $result);
    }

    public function testThenReturnsANewRejectedPromiseIfCallbackThrows()
    {
        $e = new \Exception("foo");
        $f = new \Exception("bar");
        $rejected = function () use ($f) {
            throw $f;
        };

        $promise = new RejectedPromise($e);
        $result = $promise->then(onRejected: $rejected);

        $this->assertInstanceOf(RejectedPromise::class, $result);
        $this->assertNotSame($promise, $result);

        $result->catch(function ($reason) use ($f) {
            $this->assertSame($f, $reason);
        });
    }

    public function testCatchForwardsReasonToRejectedCallbackAndReturnsAFulfilledPromise()
    {
        $e = new \Exception("foo");
        $rejected = function ($reason) use ($e) {
            $this->assertSame($e, $reason);
        };

        $promise = new RejectedPromise($e);
        $result = $promise->catch($rejected);

        $this->assertInstanceOf(FulfilledPromise::class, $result);
    }

    public function testCatchReturnsANewRejectedPromiseIfCallbackThrows()
    {
        $e = new \Exception("foo");
        $f = new \Exception("bar");
        $rejected = function () use ($f) {
            throw $f;
        };

        $promise = new RejectedPromise($e);
        $result = $promise->catch($rejected);

        $this->assertInstanceOf(RejectedPromise::class, $result);
        $this->assertNotSame($promise, $result);

        $result->catch(function ($reason) use ($f) {
            $this->assertSame($f, $reason);
        });
    }

    public function testFinallyForwardsReasonToReturnedPromise()
    {
        $e = new \Exception("foo");
        $promise = new RejectedPromise($e);

        $result = $promise->finally(fn() => null);
        $this->assertInstanceOf(RejectedPromise::class, $result);
        $this->assertNotSame($promise, $result);

        $result->catch(function($reason) use ($e) {
            $this->assertSame($e, $reason);
        });
    }

    public function testFinallyRejectsIfCallbackThrows()
    {
        $e = new \Exception("foo");
        $f = new \Exception("bar");
        $promise = new RejectedPromise($e);
        $result = $promise->finally(fn() => throw $f);

        $this->assertInstanceOf(RejectedPromise::class, $result);
        $this->assertNotSame($promise, $result);

        $result->catch(function($reason) use ($f) {
            $this->assertSame($f, $reason);
        });
    }

}
