<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AlterQuestionDerivationCandidatesAddProfileAxes extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('liberal_art_code', 'question_derivation_candidates')) {
            $this->db->query(<<<'SQL'
ALTER TABLE `question_derivation_candidates`
  ADD COLUMN `liberal_art_code` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER `primary_dimension`
SQL);
        }

        if (! $this->db->fieldExists('assessment_aspect', 'question_derivation_candidates')) {
            $this->db->query(<<<'SQL'
ALTER TABLE `question_derivation_candidates`
  ADD COLUMN `assessment_aspect` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER `liberal_art_code`
SQL);
        }

        if (! $this->indexExists('question_derivation_candidates', 'ix_qdc_art_aspect')) {
            $this->db->query(<<<'SQL'
ALTER TABLE `question_derivation_candidates`
  ADD KEY `ix_qdc_art_aspect` (`liberal_art_code`, `assessment_aspect`)
SQL);
        }
    }

    public function down(): void
    {
        if ($this->indexExists('question_derivation_candidates', 'ix_qdc_art_aspect')) {
            $this->db->query(
                'ALTER TABLE `question_derivation_candidates` DROP KEY `ix_qdc_art_aspect`',
            );
        }

        if ($this->db->fieldExists('assessment_aspect', 'question_derivation_candidates')) {
            $this->db->query(
                'ALTER TABLE `question_derivation_candidates` DROP COLUMN `assessment_aspect`',
            );
        }

        if ($this->db->fieldExists('liberal_art_code', 'question_derivation_candidates')) {
            $this->db->query(
                'ALTER TABLE `question_derivation_candidates` DROP COLUMN `liberal_art_code`',
            );
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = $this->db->query(
            <<<'SQL'
SELECT COUNT(*) AS `index_count`
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = ?
  AND INDEX_NAME = ?
SQL,
            [$table, $index],
        )->getRowArray();

        return is_array($row) && (int) ($row['index_count'] ?? 0) > 0;
    }
}
