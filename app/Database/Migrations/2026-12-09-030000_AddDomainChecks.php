<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddDomainChecks extends Migration
{
    public function up(): void
    {
        if ($this->db->DBDriver !== 'Postgre') {
            return;
        }

        $this->addCheck(
            'cv_download_payments',
            'cv_download_payments_status_check',
            "status IN ('pending', 'approved', 'rejected')",
        );
        $this->addCheck(
            'cv_download_payments',
            'cv_download_payments_amount_check',
            'amount_idr >= 0',
        );
        $this->addCheck(
            'job_matches',
            'job_matches_score_check',
            'score IS NULL OR (score BETWEEN 0 AND 100)',
        );
        $this->addCheck(
            'job_matches',
            'job_matches_status_check',
            "status IN ('new', 'saved', 'hidden')",
        );
        $this->addCheck(
            'job_application_trackers',
            'job_application_status_check',
            "application_status IN ('not_applied', 'applied', 'interviewing', 'offer', 'rejected', 'withdrawn')",
        );
    }

    public function down(): void
    {
        if ($this->db->DBDriver !== 'Postgre') {
            return;
        }

        foreach ([
            'cv_download_payments_status_check',
            'cv_download_payments_amount_check',
            'job_matches_score_check',
            'job_matches_status_check',
            'job_application_status_check',
        ] as $constraint) {
            $table = str_starts_with($constraint, 'cv_download')
                ? 'cv_download_payments'
                : (str_starts_with($constraint, 'job_application')
                    ? 'job_application_trackers'
                    : 'job_matches');
            $this->db->query(
                'ALTER TABLE public.' . $this->db->prefixTable($table)
                . ' DROP CONSTRAINT IF EXISTS ' . $constraint,
            );
        }
    }

    private function addCheck(string $table, string $constraint, string $expression): void
    {
        $this->db->query(
            'ALTER TABLE public.' . $this->db->prefixTable($table)
            . ' ADD CONSTRAINT ' . $constraint . ' CHECK (' . $expression . ')',
        );
    }
}
