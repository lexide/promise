<?php

namespace Lexide\Promise\Internal;

use Lexide\Promise\Exception\PromiseException;
use Lexide\Promise\PromiseInterface;
use function Lexide\Promise\resolve;

class FulfilledPromise implements PromiseInterface
{

    /**
     * @var mixed
     */
    protected $value;

    /**
     * @param mixed $value
     * @throws PromiseException
     */
    public function __construct(mixed $value = null)
    {
        if ($value instanceof PromiseInterface) {
            throw new PromiseException(
                "You cannot create Lexide\\Promise\\Internal\\FulfilledPromise with a promise. " .
                "Use Lexide\\Promise\\resolve(\$promiseOrValue) instead."
            );
        }

        $this->value = $value;
    }

    /**
     * {@inheritDoc}
     */
    public function then(?callable $onFulfilled = null, ?callable $onRejected = null): PromiseInterface
    {
        if (null === $onFulfilled) {
            return $this;
        }

        try {
            $result = $onFulfilled($this->value);
            return resolve($result);
        } catch (\Throwable $exception) {
            return new RejectedPromise($exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function catch(callable $onRejected): PromiseInterface
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function finally(callable $onFulfilledOrRejected): PromiseInterface
    {
        return $this->then(function ($value) use ($onFulfilledOrRejected): PromiseInterface {
            return resolve($onFulfilledOrRejected())->then(function () use ($value) {
                return $value;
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
