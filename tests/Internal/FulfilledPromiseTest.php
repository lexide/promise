<?php

namespace Lexide\Promise\Test\Internal;

use Lexide\Promise\Exception\PromiseException;
use Lexide\Promise\Internal\FulfilledPromise;
use Lexide\Promise\Internal\RejectedPromise;
use Lexide\Promise\PromiseInterface;
use PHPUnit\Framework\TestCase;

/**
 * @template T
 */
class FulfilledPromiseTest extends TestCase
{

    public function testThrowsWhenCreatedWithAPromise()
    {
        $this->expectException(PromiseException::class);

        new FulfilledPromise(\Mockery::mock(PromiseInterface::class));
    }

    public function testThenDefaultsForNoFulfilledCallback()
    {
        $promise = new FulfilledPromise(1);
        $this->assertSame($promise, $promise->then());
    }

    public function testThenDoesNotCallRejectedCallback()
    {
        $promise = new FulfilledPromise(1);
        $calledCount = 0;
        $rejected = function () use (&$calledCount) {
            $calledCount += 1;
        };
        $promise->then(onRejected: $rejected);
        $this->assertSame(0, $calledCount);
    }

    public function testThenForwardsValueToFulfilledCallbackAndReturnsANewPromise()
    {
        $value = 123;
        $fulfilled = function($promiseValue) use ($value) {
            $this->assertSame($value, $promiseValue);
            return $value;
        };
        $promise = new FulfilledPromise($value);
        $result = $promise->then($fulfilled);
        $this->assertInstanceOf(FulfilledPromise::class, $result);
        $this->assertNotSame($promise, $result);
    }

    public function testThenRejectsWhenFulfilledCallbackThrows()
    {
        $fulfilled = function() {
            throw new \Exception("foo");
        };
        $promise = new FulfilledPromise(1);
        $result = $promise->then($fulfilled);
        $this->assertInstanceOf(RejectedPromise::class, $result);
    }

    public function testCatchDoesNotCallRejectedCallback()
    {
        $promise = new FulfilledPromise(1);
        $calledCount = 0;
        $rejected = function () use (&$calledCount) {
            $calledCount += 1;
        };
        $promise->catch($rejected);
        $this->assertSame(0, $calledCount);
    }

    // finally forwards value to returned promise
    public function testFinallyForwardsValueToReturnedPromise()
    {
        $value = 321;
        $callback = function($promiseValue) use ($value) {
            $this->assertSame($value, $promiseValue);
        };
        $promise = new FulfilledPromise($value);
        $result = $promise->finally(fn() => null);
        $this->assertInstanceOf(FulfilledPromise::class, $result);
        $this->assertNotSame($promise, $result);
        $result->then($callback);

    }

    public function testFinallyRejectsIfCallbackThrows()
    {
        $callback = function() {
            throw new \Exception("foo");
        };
        $promise = new FulfilledPromise(1);
        $result = $promise->finally($callback);
        $this->assertInstanceOf(RejectedPromise::class, $result);
    }

}
