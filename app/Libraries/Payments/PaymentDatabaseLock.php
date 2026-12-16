<?php

declare(strict_types=1);

namespace App\Libraries\Payments;

use CodeIgniter\Database\BaseConnection;

final class PaymentDatabaseLock
{
    private const LOCK_ID = 73910421;

    public static function acquire(BaseConnection $database): void
    {
        if ($database->DBDriver === 'Postgre') {
            // Transaction-scoped locks remain attached to the transaction in Supavisor transaction mode.
            $result = $database->query('SELECT pg_advisory_xact_lock(?)', [self::LOCK_ID]);
            if ($result === false || ! $database->transStatus()) {
                throw new PaymentException(lang('Payments.transaction_failed'));
            }
        }
    }
}
