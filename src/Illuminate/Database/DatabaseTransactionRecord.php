<?php

namespace Illuminate\Database;

use Closure;
use WeakMap;

class DatabaseTransactionRecord
{
    /**
     * The name of the database connection.
     *
     * @var string
     */
    public $connection;

    /**
     * The transaction level.
     *
     * @var int
     */
    public $level;

    /**
     * The parent instance of this transaction.
     *
     * @var \Illuminate\Database\DatabaseTransactionRecord|null
     */
    public $parent;

    /**
     * The callbacks that should be executed after committing.
     *
     * @var array
     */
    protected $callbacks = [];

    /**
     * The callbacks that should be executed after rollback.
     *
     * @var array
     */
    protected $callbacksForRollback = [];

    /**
     * The callbacks that restore the objects written during the transaction, keyed by object.
     *
     * @var \WeakMap<object, \Closure>|null
     */
    protected $restorers;

    /**
     * Create a new database transaction record instance.
     *
     * @param  string  $connection
     * @param  int  $level
     * @param  \Illuminate\Database\DatabaseTransactionRecord|null  $parent
     */
    public function __construct($connection, $level, ?DatabaseTransactionRecord $parent = null)
    {
        $this->connection = $connection;
        $this->level = $level;
        $this->parent = $parent;
    }

    /**
     * Register a callback to be executed after committing.
     *
     * @param  callable  $callback
     * @return void
     */
    public function addCallback($callback)
    {
        $this->callbacks[] = $callback;
    }

    /**
     * Register a callback to be executed after rollback.
     *
     * @param  callable  $callback
     * @return void
     */
    public function addCallbackForRollback($callback)
    {
        $this->callbacksForRollback[] = $callback;
    }

    /**
     * Register how to restore an object after rollback, unless an earlier state is already known.
     *
     * @param  object  $object
     * @param  \Closure  $restorer
     * @return void
     */
    public function addRestorer($object, Closure $restorer)
    {
        $this->restorers ??= new WeakMap;

        $this->restorers[$object] ??= $restorer;
    }

    /**
     * Pass the restorers to the parent transaction, which may still be rolled back.
     *
     * @return void
     */
    public function passRestorersToParent()
    {
        if ($this->parent) {
            foreach ($this->restorers ?? [] as $object => $restorer) {
                $this->parent->addRestorer($object, $restorer);
            }
        }

        $this->restorers = null;
    }

    /**
     * Restore the objects that were written during the transaction.
     *
     * @return void
     */
    public function restoreObjects()
    {
        foreach ($this->restorers ?? [] as $object => $restorer) {
            $restorer($object);
        }

        $this->restorers = null;
    }

    /**
     * Execute all of the callbacks.
     *
     * @return void
     */
    public function executeCallbacks()
    {
        foreach ($this->callbacks as $callback) {
            $callback();
        }
    }

    /**
     * Execute all of the callbacks for rollback.
     *
     * @return void
     */
    public function executeCallbacksForRollback()
    {
        foreach ($this->callbacksForRollback as $callback) {
            $callback();
        }
    }

    /**
     * Get all of the callbacks.
     *
     * @return array
     */
    public function getCallbacks()
    {
        return $this->callbacks;
    }

    /**
     * Get all of the callbacks for rollback.
     *
     * @return array
     */
    public function getCallbacksForRollback()
    {
        return $this->callbacksForRollback;
    }
}
