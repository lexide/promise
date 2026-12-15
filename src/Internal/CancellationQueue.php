<?php

namespace Lexide\Promise\Internal;

class CancellationQueue
{

    /**
     * @var bool
     */
    protected $started = false;

    /**
     * @var object[]
     */
    protected $queue = [];

    /**
     * @throws \Throwable
     */
    public function __invoke(): void
    {
        if ($this->started) {
            return;
        }

        $this->started = true;
        $this->drain();
    }

    /**
     * @param mixed $cancellable
     * @throws \Throwable
     */
    public function enqueue(mixed $cancellable): void
    {
        if (!is_object($cancellable) || !method_exists($cancellable, 'then') || !method_exists($cancellable, 'cancel')) {
            return;
        }

        $length = array_push($this->queue, $cancellable);

        if ($this->started && 1 === $length) {
            $this->drain();
        }
    }

    /**
     * @throws \Throwable
     */
    protected function drain(): void
    {
        for ($i = key($this->queue) ?? 0; isset($this->queue[$i]); $i++) {
            $cancellable = $this->queue[$i];
            assert(method_exists($cancellable, 'cancel'));

            $exception = null;

            try {
                $cancellable->cancel();
            } catch (\Throwable $exception) {
            }

            unset($this->queue[$i]);

            if ($exception) {
                throw $exception;
            }
        }

        $this->queue = [];
    }
}
