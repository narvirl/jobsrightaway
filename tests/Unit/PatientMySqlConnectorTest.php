<?php

namespace Tests\Unit;

use App\Services\PatientMySqlConnector;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

class PatientMySqlConnectorTest extends TestCase
{
    public function test_it_waits_for_a_free_connection(): void
    {
        Sleep::fake();
        $connector = $this->connectorFailing(2, "SQLSTATE[HY000] [1226] User has exceeded the 'max_user_connections' resource");

        $this->assertInstanceOf(PDO::class, $connector->createConnection('sqlite::memory:', [], []));
        Sleep::assertSleptTimes(2);
    }

    public function test_other_errors_fail_at_once(): void
    {
        Sleep::fake();
        $connector = $this->connectorFailing(1, 'SQLSTATE[HY000] [1045] Access denied');

        try {
            $connector->createConnection('sqlite::memory:', [], []);
            $this->fail('The wrong password was accepted.');
        } catch (PDOException) {
            Sleep::assertNeverSlept();
        }
    }

    public function test_mysql_uses_it(): void
    {
        $this->assertInstanceOf(PatientMySqlConnector::class, app('db.connector.mysql'));
    }

    private function connectorFailing(int $times, string $message): PatientMySqlConnector
    {
        return new class($times, $message) extends PatientMySqlConnector
        {
            public function __construct(private int $failures, private string $message) {}

            protected function openConnection(string $dsn, ?string $username, ?string $password, array $options): PDO
            {
                if ($this->failures-- > 0) {
                    throw new PDOException($this->message);
                }

                return new PDO('sqlite::memory:');
            }
        };
    }
}
