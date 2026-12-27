<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use PDOException;

/**
 * On free hosting, the database sleeps when nobody uses LibSpot.
 * The first visit wakes it up, but that takes a few seconds.
 * This connector waits and tries again, so the visitor doesn't see an error.
 */
class PatientMySqlConnector extends MySqlConnector
{
    // Try once a second, for about 30 seconds
    private const MAX_TRIES = 30;

    // MySQL error numbers that mean "not ready yet"
    private const NOT_READY = [2002, 2006, 2013, 1053];

    public function createConnection($dsn, array $config, array $options)
    {
        for ($try = 1; ; $try++) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (PDOException $e) {
                // A wrong password or a similar problem won't fix itself, so stop right away
                if ($try >= self::MAX_TRIES || ! in_array((int) $e->getCode(), self::NOT_READY, true)) {
                    throw $e;
                }

                Sleep::for(1)->second();
            }
        }
    }
}
