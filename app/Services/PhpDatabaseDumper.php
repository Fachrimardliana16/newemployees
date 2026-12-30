<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Streams a database dump without shelling out to mysqldump.
 *
 * Shared hosts often disable proc_open, which makes spatie/db-dumper fail.
 * This dumper only needs PDO and writes table by table so memory stays low.
 */
class PhpDatabaseDumper
{
    /**
     * @return array{bytes: int, extension: string}
     */
    public function dumpTo(string $path): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return $this->dumpSqlite($connection, $path);
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new \RuntimeException('Driver database "'.$driver.'" belum didukung untuk backup.');
        }

        return $this->dumpMySql($connection, $path);
    }

    /**
     * @return array{bytes: int, extension: string}
     */
    private function dumpSqlite(\Illuminate\Database\Connection $connection, string $path): array
    {
        $database = (string) config('database.connections.sqlite.database');

        if ($database === ':memory:' || $database === '') {
            throw new \RuntimeException('Database SQLite in-memory tidak dapat dibackup.');
        }

        if (! str_starts_with($database, '/')) {
            $database = base_path($database);
        }

        if (! is_file($database)) {
            throw new \RuntimeException('File database SQLite tidak ditemukan: '.$database);
        }

        try {
            $connection->getPdo()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        } catch (\Throwable) {
            // WAL may not be enabled; copying the main file is still valid.
        }

        if (! copy($database, $path)) {
            throw new \RuntimeException('Gagal menyalin file database SQLite.');
        }

        return ['bytes' => (int) filesize($path), 'extension' => 'sqlite'];
    }

    /**
     * @return array{bytes: int, extension: string}
     */
    private function dumpMySql(\Illuminate\Database\Connection $connection, string $path): array
    {
        $config = (array) config('database.connections.'.$connection->getName(), []);
        $pdo = $this->createMySqlPdo($config);
        $database = (string) $connection->getDatabaseName();
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new \RuntimeException('Gagal membuka file dump untuk ditulis.');
        }

        try {
            fwrite($handle, "-- Database backup: {$database}\n");
            fwrite($handle, '-- Generated: '.now()->toDateTimeString()."\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tablesStatement = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStatement->fetchAll(\PDO::FETCH_COLUMN, 0);
            $tablesStatement->closeCursor();

            foreach ($tables as $table) {
                $quotedTable = '`'.str_replace('`', '``', (string) $table).'`';
                $createStatement = $pdo->query('SHOW CREATE TABLE '.$quotedTable);
                $createRow = $createStatement->fetch(\PDO::FETCH_NUM);
                $createStatement->closeCursor();

                if (! $createRow) {
                    continue;
                }

                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n{$createRow[1]};\n\n");

                $statement = $pdo->query('SELECT * FROM '.$quotedTable);
                $rows = [];
                $chunkBytes = 0;

                while (($row = $statement->fetch(\PDO::FETCH_ASSOC)) !== false) {
                    $values = [];

                    foreach ($row as $value) {
                        $values[] = $this->quoteValue($pdo, $value);
                    }

                    $insertRow = '('.implode(',', $values).')';
                    $rows[] = $insertRow;
                    $chunkBytes += strlen($insertRow);

                    if (count($rows) >= 200 || $chunkBytes >= 1048576) {
                        $this->writeInsert($handle, $quotedTable, $rows);
                        $rows = [];
                        $chunkBytes = 0;
                    }
                }

                $statement->closeCursor();

                if ($rows !== []) {
                    $this->writeInsert($handle, $quotedTable, $rows);
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n");

            return ['bytes' => (int) ftell($handle), 'extension' => 'sql'];
        } finally {
            fclose($handle);
            $pdo = null;
        }
    }

    /**
     * Dedicated unbuffered connection so a long dump cannot interfere with
     * the application's PDO connection.
     *
     * @param  array<string, mixed>  $config
     */
    private function createMySqlPdo(array $config): \PDO
    {
        $parts = [];

        if (! empty($config['unix_socket'])) {
            $parts[] = 'unix_socket='.$config['unix_socket'];
        } else {
            $parts[] = 'host='.($config['host'] ?? '127.0.0.1');
            $parts[] = 'port='.($config['port'] ?? 3306);
        }

        $parts[] = 'dbname='.($config['database'] ?? '');
        $parts[] = 'charset='.($config['charset'] ?? 'utf8mb4');

        $options = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_TIMEOUT => 60,
        ];

        if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
            $options[\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY] = false;
        }

        return new \PDO(
            'mysql:'.implode(';', $parts),
            (string) ($config['username'] ?? ''),
            (string) ($config['password'] ?? ''),
            $options
        );
    }

    /**
     * @param  resource  $handle
     * @param  array<int, string>  $rows
     */
    private function writeInsert($handle, string $quotedTable, array $rows): void
    {
        fwrite($handle, "INSERT INTO {$quotedTable} VALUES ".implode(',', $rows).";\n");
    }

    private function quoteValue(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $quoted = $pdo->quote((string) $value);

        return $quoted === false ? "''" : $quoted;
    }
}
