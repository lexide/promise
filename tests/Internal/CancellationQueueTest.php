<?php

namespace Lexide\Promise\Test\Internal;

use Lexide\Promise\Internal\CancellationQueue;
use Lexide\Promise\PromiseInterface;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class CancellationQueueTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testAcceptsSimpleCancellableThenable(): void
    {
        $p = new class {
            public bool $cancelCalled = false;

            public function then() {}

            public function cancel() {
                $this->cancelCalled = true;
            }
        };

        $cancellationQueue = new CancellationQueue();
        $cancellationQueue->enqueue($p);

        $cancellationQueue();

        self::assertTrue($p->cancelCalled);
    }

    public function testIgnoresSimpleCancellable(): void
    {
        $p = new class {
            public bool $cancelCalled = false;

            public function cancel() {
                $this->cancelCalled = true;
            }
        };

        $cancellationQueue = new CancellationQueue();
        $cancellationQueue->enqueue($p);

        $cancellationQueue();

        self::assertFalse($p->cancelCalled);
    }

    public function testCallsCancelOnPromisesEnqueuedBeforeStart(): void
    {
        $promise1 = \Mockery::mock(PromiseInterface::class);
        $promise1->shouldReceive("cancel")->once();
        $promise2 = \Mockery::mock(PromiseInterface::class);
        $promise2->shouldReceive("cancel")->once();

        $cancellationQueue = new CancellationQueue();
        $cancellationQueue->enqueue($promise1);
        $cancellationQueue->enqueue($promise2);

        $cancellationQueue();
    }

    public function testCallsCancelOnPromisesEnqueuedAfterStart(): void
    {
        $promise1 = \Mockery::mock(PromiseInterface::class);
        $promise1->shouldReceive("cancel")->once();
        $promise2 = \Mockery::mock(PromiseInterface::class);
        $promise2->shouldReceive("cancel")->once();

        $cancellationQueue = new CancellationQueue();

        $cancellationQueue();

        $cancellationQueue->enqueue($promise1);
        $cancellationQueue->enqueue($promise2);
    }

    public function testDoesNotCallCancelTwiceWhenStartedTwice(): void
    {
        $promise = \Mockery::mock(PromiseInterface::class);
        $promise->shouldReceive("cancel")->once();

        $cancellationQueue = new CancellationQueue();
        $cancellationQueue->enqueue($promise);

        $cancellationQueue();
        $cancellationQueue();
    }

    public function testRethrowsExceptionsThrownFromCancel(): void
    {
        $message = "foo";
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage($message);

        $promise = \Mockery::mock(PromiseInterface::class);
        $promise->shouldReceive("cancel")->andThrow(new \Exception($message));

        $cancellationQueue = new CancellationQueue();
        $cancellationQueue->enqueue($promise);

        $cancellationQueue();
    }

}
