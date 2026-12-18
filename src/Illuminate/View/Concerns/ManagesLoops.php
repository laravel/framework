<?php

namespace Illuminate\View\Concerns;

use Illuminate\Support\LazyCollection;

use function count;

trait ManagesLoops
{
    /**
     * The stack of in-progress loops.
     *
     * @var array
     */
    protected $loopsStack = [];

    /**
     * Add new loop to the stack.
     *
     * @param  \Countable|array  $data
     * @return void
     */
    public function addLoop($data)
    {
        $length = is_countable($data) && ! $data instanceof LazyCollection
            ? count($data)
            : null;

        $depth = count($this->loopsStack);

        $this->loopsStack[] = [
            'iteration' => 0,
            'index' => 0,
            'remaining' => $length ?? null,
            'count' => $length,
            'first' => true,
            'last' => isset($length) ? $length === 1 : null,
            'odd' => false,
            'even' => true,
            'depth' => $depth + 1,
            'parent' => $depth ? (object) $this->loopsStack[$depth - 1] : null,
        ];
    }

    /**
     * Increment the top loop's indices.
     *
     * @return void
     */
    public function incrementLoopIndices()
    {
        $index = count($this->loopsStack) - 1;
        $loop = $this->loopsStack[$index];

        $loop['index'] = $loop['iteration']++;
        $loop['first'] = $loop['index'] === 0;
        $loop['odd'] = ! $loop['odd'];
        $loop['even'] = ! $loop['even'];

        if (isset($loop['count'])) {
            $loop['remaining']--;
            $loop['last'] = $loop['remaining'] === 0;
        }

        $this->loopsStack[$index] = $loop;
    }

    /**
     * Pop a loop from the top of the loop stack.
     *
     * @return void
     */
    public function popLoop()
    {
        array_pop($this->loopsStack);
    }

    /**
     * Get an instance of the last loop in the stack.
     *
     * @return \stdClass|null
     */
    public function getLastLoop()
    {
        if ($this->loopsStack) {
            return (object) $this->loopsStack[count($this->loopsStack) - 1];
        }
    }

    /**
     * Get the entire loop stack.
     *
     * @return array
     */
    public function getLoopStack()
    {
        return $this->loopsStack;
    }
}
