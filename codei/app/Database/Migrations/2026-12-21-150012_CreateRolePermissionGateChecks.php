<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateRolePermissionGateChecks extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `role_permission_gate_checks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gate_check_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `run_id` BIGINT UNSIGNED NULL,
  `actor_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `role_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `required_liberal_art_code` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evaluation_id` BIGINT UNSIGNED NULL,
  `personal_authority_active` TINYINT(1) UNSIGNED NOT NULL,
  `competence_gate_passed` TINYINT(1) UNSIGNED NOT NULL,
  `other_competencies_passed` TINYINT(1) UNSIGNED NOT NULL,
  `permission_validated` TINYINT(1) UNSIGNED NOT NULL,
  `gate_outcome` VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `checked_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rpgc_gate_check_reference` (`gate_check_reference`),
  KEY `ix_rpgc_actor_role_checked` (`actor_reference`, `role_reference`, `checked_at`),
  KEY `ix_rpgc_run_id` (`run_id`),
  KEY `ix_rpgc_evaluation_id` (`evaluation_id`),
  CONSTRAINT `fk_rpgc_run` FOREIGN KEY (`run_id`)
    REFERENCES `question_derivation_runs` (`id`)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_rpgc_evaluation` FOREIGN KEY (`evaluation_id`)
    REFERENCES `actor_profile_art_evaluations` (`id`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_bin
SQL);
    }

    public function down(): void
    {
        $this->forge->dropTable('role_permission_gate_checks', true);
    }
}
