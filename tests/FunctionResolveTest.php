<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Internal\FulfilledPromise;
use Lexide\Promise\Promise;
use Lexide\Promise\PromiseInterface;
use PHPUnit\Framework\TestCase;
use function Lexide\Promise\resolve;

class FunctionResolveTest extends TestCase
{

    public function testResolvingWithAPromise()
    {
        $promise = \Mockery::mock(PromiseInterface::class);
        $this->assertSame($promise, resolve($promise));
    }

    public function testResolvingWithAValue()
    {
        $value = 123;
        $promise = resolve($value);
        $this->assertInstanceOf(FulfilledPromise::class, $promise);
        $promise->then(function ($promiseValue) use ($value) {
            $this->assertSame($value, $promiseValue);
        });
    }

    public function testResolvingWithAThenable()
    {
        $thenable = new class {
            public bool $thenCalled = false;
            public function then($resolve, $reject): void
            {
                $this->thenCalled = true;
            }
        };

        $this->assertFalse($thenable->thenCalled);
        $promise = resolve($thenable);
        $this->assertInstanceOf(Promise::class, $promise);
        $this->assertTrue($thenable->thenCalled);
    }

    public function testResolvingWithACancelableThenable()
    {
        $cancelable = new class {
            public bool $cancelCalled = false;
            public function then($resolve, $reject): void {}
            public function cancel(): void
            {
                $this->cancelCalled = true;
            }
        };

        $promise = resolve($cancelable);
        $this->assertInstanceOf(Promise::class, $promise);
        $this->assertFalse($cancelable->cancelCalled);
        $promise->cancel();
        $this->assertTrue($cancelable->cancelCalled);
    }

}
