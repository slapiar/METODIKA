<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateActorProfileArtEvaluations extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `actor_profile_art_evaluations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evaluation_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `actor_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `cycle_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `liberal_art_code` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `sss_coordinate` CHAR(1) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `predisposition_value` TINYINT(1) UNSIGNED NOT NULL,
  `realization_value` TINYINT(1) UNSIGNED NOT NULL,
  `competence_confirmed` TINYINT(1) UNSIGNED NOT NULL,
  `diagnostic_state` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `validated_by_authority_reference` VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `valid_from` DATETIME(6) NOT NULL,
  `valid_until` DATETIME(6) NULL,
  `evaluated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_apae_evaluation_reference` (`evaluation_reference`),
  UNIQUE KEY `uq_apae_actor_cycle_art` (`actor_reference`, `cycle_reference`, `liberal_art_code`),
  KEY `ix_apae_actor_art_valid` (`actor_reference`, `liberal_art_code`, `valid_from`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_bin
SQL);
    }

    public function down(): void
    {
        $this->forge->dropTable('actor_profile_art_evaluations', true);
    }
}
