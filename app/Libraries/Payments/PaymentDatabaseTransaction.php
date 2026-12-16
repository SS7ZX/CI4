<?php

declare(strict_types=1);

namespace App\Libraries\Payments;

use CodeIgniter\Database\BaseConnection;

final class PaymentDatabaseTransaction
{
    public static function begin(BaseConnection $database): void
    {
        if (! $database->transBegin()) {
            throw new PaymentException(lang('Payments.transaction_failed'));
        }
    }

    public static function commit(BaseConnection $database): void
    {
        if (! $database->transStatus()) {
            $database->transRollback();

            throw new PaymentException(lang('Payments.transaction_failed'));
        }

        if (! $database->transCommit()) {
            $database->transRollback();

            throw new PaymentException(lang('Payments.transaction_failed'));
        }
    }
}
