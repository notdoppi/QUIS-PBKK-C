<?php

namespace App\Services;

use RuntimeException;

trait LocksDatabaseRows
{
    private function beginWriteTransaction(): void
    {
        if (! $this->db->transException(true)->transStart()) {
            throw new RuntimeException('Transaksi database gagal dimulai.');
        }
    }

    private function lockRows(string $sql, array $bindings)
    {
        if ($this->db->DBDriver === 'SQLite3') {
            // Reserve SQLite's writer lock before reading the state to be updated.
            $this->db->query('UPDATE bookings SET id = id WHERE 1 = 0');
        } else {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->query($sql, $bindings);
    }
}
