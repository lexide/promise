<?php

namespace Lexide\Promise\Exception;

/**
 * Represents an exception that is a composite of one or more other exceptions.
 *
 * This exception is useful in situations where a promise must be rejected
 * with multiple exceptions. It is used for example to reject the returned
 * promise from `all()` and `any()` when too many input promises reject.
 */
class CompositeException extends PromiseException
{
    /**
     * @var \Throwable[]
     */
    protected array $throwables;

    /**
     * @param string $message
     * @param int $code
     * @param ?\Throwable $previous
     * @param \Throwable[] $throwables
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null, array $throwables = [])
    {
        parent::__construct($message, $code, $previous);

        $this->throwables = $throwables;
    }

    /**
     * @return \Throwable[]
     */
    public function getThrowables(): array
    {
        return $this->throwables;
    }
}
