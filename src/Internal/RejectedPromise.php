<?php

namespace Lexide\Promise\Internal;

use Lexide\Promise\PromiseInterface;
use function Lexide\Promise\checkExceptionTypeHint;
use function Lexide\Promise\resolve;

class RejectedPromise implements PromiseInterface
{

    /**
     * @var \Throwable
     */
    protected $reason;

    /**
     * @param \Throwable $reason
     */
    public function __construct(\Throwable $reason)
    {
        $this->reason = $reason;
    }

    /**
     * {@inheritDoc}
     */
    public function then(?callable $onFulfilled = null, ?callable $onRejected = null): PromiseInterface
    {
        if (null === $onRejected) {
            return $this;
        }

        try {
            return resolve($onRejected($this->reason));
        } catch (\Throwable $exception) {
            return new RejectedPromise($exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function catch(callable $onRejected): PromiseInterface
    {
        if (!checkExceptionTypeHint($onRejected, $this->reason)) {
            return $this;
        }

        return $this->then(null, $onRejected);
    }

    /**
     * {@inheritDoc}
     */
    public function finally(callable $onFulfilledOrRejected): PromiseInterface
    {
        return $this->then(null, function (\Throwable $reason) use ($onFulfilledOrRejected): PromiseInterface {
            return resolve($onFulfilledOrRejected())->then(function () use ($reason): PromiseInterface {
                return new RejectedPromise($reason);
            });
        });
    }

    /**
     * {@inheritDoc}
     */
    public function cancel(): void
    {
        // no-op
    }
}
