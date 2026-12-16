<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;
use RuntimeException;

final class AddQrisNotificationReconciliation extends Migration
{
    private bool $isPostgre;

    public function up(): void
    {
        $this->isPostgre = $this->db->DBDriver === 'Postgre';
        if (! $this->db->tableExists('cv_download_payments')) {
            throw new RuntimeException('The cv_download_payments table must exist before QRIS reconciliation is installed.');
        }

        $this->forge->addField([
            'id' => $this->uuidField(),
            'invoice_no' => ['type' => 'VARCHAR', 'constraint' => 64],
            'user_id' => ['type' => 'BIGINT'],
            'cv_id' => $this->uuidField(),
            'base_amount' => ['type' => 'INTEGER'],
            'unique_code' => ['type' => 'SMALLINT'],
            'active_unique_code' => ['type' => 'SMALLINT', 'null' => true],
            'total_amount' => ['type' => 'INTEGER'],
            'active_amount' => ['type' => 'INTEGER', 'null' => true],
            'active_cv_id' => $this->nullableUuidField(),
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'expires_at' => $this->timestampField(),
            'paid_at' => $this->timestampField(true),
            'verified_by' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'admin_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => $this->timestampField(),
            'updated_at' => $this->timestampField(),
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('cv_id', 'cvs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('qris_payment_invoices', true);
        $this->db->resetDataCache();
        $this->assertColumns('qris_payment_invoices', [
            'id', 'invoice_no', 'user_id', 'cv_id', 'base_amount', 'unique_code',
            'active_unique_code', 'total_amount', 'active_amount', 'active_cv_id',
            'status', 'expires_at', 'paid_at', 'verified_by', 'admin_note', 'created_at', 'updated_at',
        ]);
        if ($this->isPostgre) {
            $this->assertPostgreTypes('qris_payment_invoices', [
                'id' => 'uuid',
                'invoice_no' => 'character varying',
                'user_id' => 'bigint',
                'cv_id' => 'uuid',
                'base_amount' => 'integer',
                'unique_code' => 'smallint',
                'active_unique_code' => 'smallint',
                'total_amount' => 'integer',
                'active_amount' => 'integer',
                'active_cv_id' => 'uuid',
                'status' => 'character varying',
                'expires_at' => 'timestamp with time zone',
                'paid_at' => 'timestamp with time zone',
                'created_at' => 'timestamp with time zone',
                'updated_at' => 'timestamp with time zone',
            ]);
        }
        if ($this->isPostgre) {
            $invoiceTable = 'public.' . $this->db->protectIdentifiers(
                $this->db->prefixTable('qris_payment_invoices'),
                false,
                true,
            );
            $this->ensurePostgreConstraint(
                $invoiceTable,
                'qris_payment_invoices_status_check',
                "CHECK (status IN ('pending', 'reported', 'expired', 'approved', 'rejected'))",
            );
            $this->ensurePostgreConstraint(
                $invoiceTable,
                'qris_payment_invoices_amount_check',
                'CHECK (base_amount > 0 AND unique_code BETWEEN 1 AND 999 AND total_amount = base_amount + unique_code)',
            );
            if ($this->db->query('ALTER TABLE ' . $invoiceTable . ' ENABLE ROW LEVEL SECURITY') === false) {
                throw new RuntimeException('Unable to enable row-level security for QRIS invoices.');
            }
        }

        $this->db->resetDataCache();
        if (! $this->db->fieldExists('invoice_id', 'cv_download_payments')) {
            $this->forge->addColumn('cv_download_payments', [
                'invoice_id' => $this->nullableUuidField(),
            ]);
            $this->db->resetDataCache();
        }
        if ($this->isPostgre) {
            $this->assertPostgreTypes('cv_download_payments', ['invoice_id' => 'uuid']);
        }

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'auto_increment' => true],
            'device_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'package_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'title' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'raw_message' => ['type' => 'TEXT'],
            'parsed_amount' => ['type' => 'INTEGER', 'null' => true],
            'matched_invoice_id' => $this->nullableUuidField(),
            'payload_hash' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => $this->timestampField(),
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('matched_invoice_id', 'qris_payment_invoices', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dana_notification_logs', true);
        $this->db->resetDataCache();
        $this->assertColumns('dana_notification_logs', [
            'id', 'device_id', 'package_name', 'title', 'raw_message', 'parsed_amount',
            'matched_invoice_id', 'payload_hash', 'status', 'ip_address', 'created_at',
        ]);
        if ($this->isPostgre) {
            $this->assertPostgreTypes('dana_notification_logs', [
                'id' => 'bigint',
                'device_id' => 'character varying',
                'package_name' => 'character varying',
                'title' => 'character varying',
                'raw_message' => 'text',
                'parsed_amount' => 'integer',
                'matched_invoice_id' => 'uuid',
                'payload_hash' => 'character varying',
                'status' => 'character varying',
                'ip_address' => 'character varying',
                'created_at' => 'timestamp with time zone',
            ]);
        }

        $this->ensureIndex('qris_payment_invoices', 'uq_qris_payment_invoices_invoice_no', ['invoice_no'], true);
        $this->ensureIndex('qris_payment_invoices', 'uq_qris_payment_invoices_active_unique_code', ['active_unique_code'], true);
        $this->ensureIndex('qris_payment_invoices', 'uq_qris_payment_invoices_active_amount', ['active_amount'], true);
        $this->ensureIndex('qris_payment_invoices', 'uq_qris_payment_invoices_active_cv_id', ['active_cv_id'], true);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_total_status_expiry', ['total_amount', 'status', 'expires_at']);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_active_amount_status_expiry', ['active_amount', 'status', 'expires_at']);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_active_cv_status_expiry', ['active_cv_id', 'status', 'expires_at']);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_user_cv_status', ['user_id', 'cv_id', 'status']);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_status_updated', ['status', 'updated_at']);
        $this->ensureIndex('qris_payment_invoices', 'idx_qris_payment_invoices_status_created', ['status', 'created_at']);
        $this->ensureIndex('dana_notification_logs', 'idx_dana_notification_logs_status_created', ['status', 'created_at']);
        $this->ensureIndex('dana_notification_logs', 'idx_dana_notification_logs_payload_hash_id', ['payload_hash', 'id']);
        $this->ensureIndex('dana_notification_logs', 'idx_dana_notification_logs_matched_invoice', ['matched_invoice_id']);
        $this->ensureIndex('cv_download_payments', 'idx_cv_download_payments_invoice', ['invoice_id']);

        if ($this->isPostgre) {
            $logTable = 'public.' . $this->db->protectIdentifiers(
                $this->db->prefixTable('dana_notification_logs'),
                false,
                true,
            );
            if ($this->db->query('ALTER TABLE ' . $logTable . ' ENABLE ROW LEVEL SECURITY') === false) {
                throw new RuntimeException('Unable to enable row-level security for notification logs.');
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('dana_notification_logs')) {
            $this->forge->dropTable('dana_notification_logs', true);
        }
        if ($this->db->tableExists('qris_payment_invoices')) {
            $this->forge->dropTable('qris_payment_invoices', true);
        }
        $this->db->resetDataCache();
        if (
            $this->db->tableExists('cv_download_payments')
            && $this->db->fieldExists('invoice_id', 'cv_download_payments')
        ) {
            $this->forge->dropColumn('cv_download_payments', 'invoice_id');
            $this->db->resetDataCache();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function uuidField(): array
    {
        return $this->isPostgre
            ? ['type' => 'UUID', 'default' => new RawSql('gen_random_uuid()')]
            : ['type' => 'VARCHAR', 'constraint' => 36];
    }

    /**
     * @return array<string, mixed>
     */
    private function nullableUuidField(): array
    {
        return $this->isPostgre
            ? ['type' => 'UUID', 'null' => true]
            : ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true];
    }

    /**
     * @return array<string, mixed>
     */
    private function timestampField(bool $nullable = false): array
    {
        return [
            'type' => $this->isPostgre ? 'TIMESTAMPTZ' : 'DATETIME',
            'null' => $nullable,
            ...($nullable ? [] : ['default' => $this->isPostgre ? new RawSql('CURRENT_TIMESTAMP') : 'CURRENT_TIMESTAMP']),
        ];
    }

    /**
     * @param list<string> $expected
     */
    private function assertColumns(string $table, array $expected): void
    {
        $actual = $this->db->getFieldNames($table);
        $missing = array_values(array_diff($expected, $actual));
        if ($missing !== []) {
            throw new RuntimeException(
                'Existing ' . $table . ' table is incomplete; missing columns: ' . implode(', ', $missing),
            );
        }
    }

    /**
     * @param list<string> $columns
     */
    private function ensureIndex(string $table, string $index, array $columns, bool $unique = false): void
    {
        $tableName = $this->db->protectIdentifiers($this->db->prefixTable($table));
        if ($this->isPostgre) {
            $tableName = 'public.' . $this->db->protectIdentifiers(
                $this->db->prefixTable($table),
                false,
                true,
            );
        }
        $indexName = $this->db->protectIdentifiers($index);
        $columnNames = implode(', ', array_map(
            fn (string $column): string => $this->db->protectIdentifiers($column),
            $columns,
        ));
        $kind = $unique ? 'UNIQUE ' : '';

        $result = $this->db->query(
            'CREATE ' . $kind . 'INDEX IF NOT EXISTS ' . $indexName . ' ON ' . $tableName . ' (' . $columnNames . ')',
        );
        if ($result === false) {
            throw new RuntimeException('Unable to create the QRIS reconciliation index ' . $index . '.');
        }
    }

    private function ensurePostgreConstraint(string $table, string $name, string $definition): void
    {
        $constraintName = $this->db->escape($name);
        if ($this->db->query(
            'DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid = '
            . $table . '::regclass AND conname = ' . $constraintName . ') THEN '
            . 'ALTER TABLE ' . $table . ' ADD CONSTRAINT '
            . $this->db->protectIdentifiers($name) . ' ' . $definition . '; '
            . 'END IF; END $$',
        ) === false) {
            throw new RuntimeException('Unable to verify the QRIS reconciliation constraint ' . $name . '.');
        }
    }

    /**
     * @param array<string, string> $expected
     */
    private function assertPostgreTypes(string $table, array $expected): void
    {
        $physicalTable = $this->db->prefixTable($table);
        $query = $this->db->query(
            'SELECT column_name, data_type FROM information_schema.columns'
            . ' WHERE table_schema = ? AND table_name = ?',
            ['public', $physicalTable],
        );
        if ($query === false) {
            throw new RuntimeException('Unable to inspect PostgreSQL column types for ' . $table . '.');
        }

        $rows = $query->getResultArray();
        $actual = [];
        foreach ($rows as $row) {
            if (is_string($row['column_name'] ?? null) && is_string($row['data_type'] ?? null)) {
                $actual[$row['column_name']] = $row['data_type'];
            }
        }

        foreach ($expected as $column => $type) {
            if (($actual[$column] ?? null) !== $type) {
                throw new RuntimeException(
                    'PostgreSQL column ' . $table . '.' . $column . ' must use type ' . $type . '.',
                );
            }
        }
    }
}
