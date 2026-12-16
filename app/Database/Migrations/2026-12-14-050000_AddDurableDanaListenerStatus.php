<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;
use RuntimeException;

final class AddDurableDanaListenerStatus extends Migration
{
    private bool $isPostgre;

    public function up(): void
    {
        $this->isPostgre = $this->db->DBDriver === 'Postgre';

        $this->forge->addField([
            'id' => ['type' => 'SMALLINT'],
            'device_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'last_seen' => $this->timestampField(),
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'updated_at' => $this->timestampField(),
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('dana_listener_status', true);
        $this->db->resetDataCache();

        $expected = ['id', 'device_id', 'last_seen', 'ip_address', 'updated_at'];
        $missing = array_values(array_diff($expected, $this->db->getFieldNames('dana_listener_status')));
        if ($missing !== []) {
            throw new RuntimeException(
                'Existing dana_listener_status table is incomplete; missing columns: ' . implode(', ', $missing),
            );
        }

        if ($this->isPostgre) {
            $table = 'public.' . $this->db->protectIdentifiers(
                $this->db->prefixTable('dana_listener_status'),
                false,
                true,
            );
            $constraint = $this->db->escape('dana_listener_status_singleton_check');
            $this->assertPostgreTypes([
                'id' => 'smallint',
                'device_id' => 'character varying',
                'last_seen' => 'timestamp with time zone',
                'ip_address' => 'character varying',
                'updated_at' => 'timestamp with time zone',
            ]);
            if ($this->db->query(
                'DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid = '
                . $table . '::regclass AND conname = ' . $constraint . ') THEN '
                . 'ALTER TABLE ' . $table
                . ' ADD CONSTRAINT dana_listener_status_singleton_check CHECK (id = 1); '
                . 'END IF; END $$',
            ) === false || $this->db->query('ALTER TABLE ' . $table . ' ENABLE ROW LEVEL SECURITY') === false) {
                throw new RuntimeException('Unable to secure the durable DANA listener status table.');
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('dana_listener_status')) {
            $this->forge->dropTable('dana_listener_status', true);
            $this->db->resetDataCache();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function timestampField(): array
    {
        return [
            'type' => $this->isPostgre ? 'TIMESTAMPTZ' : 'DATETIME',
            'default' => $this->isPostgre ? new RawSql('CURRENT_TIMESTAMP') : 'CURRENT_TIMESTAMP',
        ];
    }

    /**
     * @param array<string, string> $expected
     */
    private function assertPostgreTypes(array $expected): void
    {
        $table = $this->db->prefixTable('dana_listener_status');
        $query = $this->db->query(
            'SELECT column_name, data_type FROM information_schema.columns'
            . ' WHERE table_schema = ? AND table_name = ?',
            ['public', $table],
        );
        if ($query === false) {
            throw new RuntimeException('Unable to inspect PostgreSQL column types for dana_listener_status.');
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
                    'PostgreSQL column dana_listener_status.' . $column . ' must use type ' . $type . '.',
                );
            }
        }
    }
}
