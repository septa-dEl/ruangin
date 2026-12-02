<?php

namespace App\Exceptions;

use RuntimeException;

class BookingConflictException extends RuntimeException
{
    /** @param array<int, array{type: string, label: string, start: string, end: string}> $conflicts */
    public function __construct(private readonly array $conflicts)
    {
        parent::__construct('Ruangan bentrok dengan jadwal lain pada rentang waktu tersebut.');
    }

    /** @return array<int, array{type: string, label: string, start: string, end: string}> */
    public function conflicts(): array
    {
        return $this->conflicts;
    }
}
