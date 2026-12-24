<?php

namespace App\Services;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;

/**
 * Waits briefly for a free MySQL connection instead of failing the page.
 *
 * The hosting plan allows 50 connections at a time. In a burst of visitors the next one is refused
 * (error 1226, or 2002 "Operation not permitted"), although a connection is usually free a moment later.
 */
class PatientMySqlConnector extends MySqlConnector
{
    /** Waits between attempts, in milliseconds. */
    private const WAITS = [150, 300, 600];

    protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
    {
        foreach (self::WAITS as $wait) {
            try {
                return $this->openConnection($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                if (! $this->isBusy($e)) {
                    throw $e;
                }

                // A random part keeps waiting visitors from all coming back at the same moment.
                Sleep::for($wait + random_int(0, 100))->milliseconds();
            }
        }

        return $this->openConnection($dsn, $username, $password, $options);
    }

    /**
     * @param  array<int, mixed>  $options
     */
    protected function openConnection(string $dsn, ?string $username, #[\SensitiveParameter] ?string $password, array $options): PDO
    {
        return parent::createPdoConnection($dsn, $username, $password, $options);
    }

    private function isBusy(PDOException $e): bool
    {
        return str_contains($e->getMessage(), '[1226]')
            || str_contains($e->getMessage(), '[1040]')
            || str_contains($e->getMessage(), 'Operation not permitted');
    }
}
