<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

final class AddDanaPaymentIntegration extends Migration
{
    public function up(): void
    {
        $isPostgre = $this->db->DBDriver === 'Postgre';
        $nullableTimestamp = [
            'type' => $isPostgre ? 'TIMESTAMPTZ' : 'DATETIME',
            'null' => true,
        ];

        $this->forge->addColumn('cv_download_payments', [
            'provider' => [
                'type' => 'VARCHAR',
                'constraint' => 24,
                'null' => true,
            ],
            'external_order_id' => [
                'type' => 'VARCHAR',
                'constraint' => 128,
                'null' => true,
            ],
            'external_transaction_id' => [
                'type' => 'VARCHAR',
                'constraint' => 128,
                'null' => true,
            ],
            'provider_paid_at' => $nullableTimestamp,
        ]);

        $this->forge->addField([
            'id' => $isPostgre
                ? ['type' => 'UUID', 'default' => new RawSql('gen_random_uuid()')]
                : ['type' => 'VARCHAR', 'constraint' => 36],
            'provider' => ['type' => 'VARCHAR', 'constraint' => 24],
            'event_id' => ['type' => 'VARCHAR', 'constraint' => 128],
            'payment_id' => $isPostgre
                ? ['type' => 'UUID', 'null' => true]
                : ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'payload_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'signature_valid' => ['type' => 'BOOLEAN', 'default' => false],
            'processing_status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'received'],
            'payload_json' => ['type' => 'TEXT', 'null' => true],
            'received_at' => [
                'type' => $isPostgre ? 'TIMESTAMPTZ' : 'DATETIME',
                'default' => $isPostgre ? new RawSql('CURRENT_TIMESTAMP') : 'CURRENT_TIMESTAMP',
            ],
            'processed_at' => $nullableTimestamp,
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['provider', 'event_id']);
        $this->forge->addKey('payment_id');
        $this->forge->addKey('processing_status');
        $this->forge->createTable('payment_provider_events');
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_provider_events', true);
        foreach (['provider', 'external_order_id', 'external_transaction_id', 'provider_paid_at'] as $column) {
            $this->forge->dropColumn('cv_download_payments', $column);
        }
    }
}
