<?php

namespace Lexide\Promise\Test;

use Lexide\Promise\Internal\RejectedPromise;
use PHPUnit\Framework\TestCase;
use function Lexide\Promise\reject;

class FunctionRejectTest extends TestCase
{
    public function testRejectReturnsARejectedPromise(): void
    {
        $e = new \Exception("foo");

        $promise = reject($e);
        $this->assertInstanceOf(RejectedPromise::class, $promise);
        $promise->catch(function ($reason) use ($e) {
            $this->assertSame($e, $reason);
        });
    }
}
