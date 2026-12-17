<?php

namespace Lexide\Promise;

use Lexide\Promise\Exception\PromiseException;

class Deferred
{

    /**
     * @var PromiseInterface
     */
    protected $promise;

    /**
     * @var ?callable
     */
    protected $resolveCallback = null;

    /**
     * @var ?callable
     */
    protected $rejectCallback = null;

    /**
     * @param ?callable $canceller
     * @throws PromiseException
     */
    public function __construct(?callable $canceller = null)
    {
        $this->promise = new Promise(function ($resolve, $reject): void {
            $this->resolveCallback = $resolve;
            $this->rejectCallback  = $reject;
        }, $canceller);
    }

    /**
     * @return PromiseInterface
     */
    public function promise(): PromiseInterface
    {
        return $this->promise;
    }

    /**
     * @param mixed $value
     */
    public function resolve(mixed $value): void
    {
        ($this->resolveCallback)($value);
    }

    /**
     * @param \Throwable $reason
     */
    public function reject(\Throwable $reason): void
    {
        ($this->rejectCallback)($reason);
    }
}
