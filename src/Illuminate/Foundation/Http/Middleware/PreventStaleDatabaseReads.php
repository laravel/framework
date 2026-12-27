<?php

namespace Illuminate\Foundation\Http\Middleware;

use Closure;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Date;

use function is_null;

class PreventStaleDatabaseReads
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(protected DatabaseManager $manager)
    {
        //
    }

    /**
     * Specify the delay for the middleware.
     *
     * @param  int  $seconds
     * @return string
     */
    public static function for($seconds)
    {
        return static::class.':'.$seconds;
    }

    /**
     * Specify that the write connection should be used until the replica has caught up.
     *
     * @return string
     */
    public static function untilReplicated()
    {
        return static::class.':0,true';
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $seconds
     * @param  bool  $untilReplicated
     * @return mixed
     */
    public function handle($request, Closure $next, $seconds = 2, $untilReplicated = false)
    {
        $session = $request->session();
        $connection = $this->manager->connection();

        $connection->useWriteConnectionWhenReading(
            $untilReplicated
                ? $this->replicaIsBehind($session, $connection)
                : $this->recentlyModified($session, $seconds)
        );

        $response = $next($request);

        if ($connection->hasModifiedRecords()) {
            $session->put('_database_modified_at', Date::now()->getTimestamp());

            if ($untilReplicated && $this->hasReplica($connection)) {
                $session->put('_database_commit_id', $connection->getLastCommitId());
            }
        }

        return $response;
    }

    /**
     * Determine if the session modified the database within the given number of seconds.
     *
     * @param  \Illuminate\Contracts\Session\Session  $session
     * @param  int  $seconds
     * @return bool
     */
    protected function recentlyModified($session, $seconds)
    {
        return $session->get('_database_modified_at', 0) >= Date::now()->subSeconds((int) $seconds)->getTimestamp();
    }

    /**
     * Determine if the replica is still missing the session's last write.
     *
     * @param  \Illuminate\Contracts\Session\Session  $session
     * @param  \Illuminate\Database\Connection  $connection
     * @return bool
     */
    protected function replicaIsBehind($session, $connection)
    {
        if (! $commitId = $session->get('_database_commit_id')) {
            return false;
        }

        if (! $connection->usingReadPdo(fn () => $connection->hasCommitId($commitId))) {
            return true;
        }

        // The replica has caught up, so there is no need to check it again until the next write...
        $session->forget('_database_commit_id');

        return false;
    }

    /**
     * Determine if the connection reads from a replica.
     *
     * @param  \Illuminate\Database\Connection  $connection
     * @return bool
     */
    protected function hasReplica($connection)
    {
        return ! is_null($connection->getRawReadPdo());
    }
}
