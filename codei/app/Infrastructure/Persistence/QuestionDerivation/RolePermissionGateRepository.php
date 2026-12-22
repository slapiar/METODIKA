<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\QuestionDerivation;

use App\Application\QuestionDerivation\Contracts\RolePermissionGatePort;
use App\Application\QuestionDerivation\Data\PermissionGateDecision;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

final class RolePermissionGateRepository implements RolePermissionGatePort
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function fromDefaultConnection(): self
    {
        return new self(Database::connect());
    }

    public function recordGateCheck(
        PermissionGateDecision $decision,
        ?int $runId = null,
    ): void {
        $inserted = $this->db->table('role_permission_gate_checks')->insert([
            'gate_check_reference' => $decision->gateCheckReference,
            'run_id' => $runId,
            'actor_reference' => $decision->actorReference,
            'role_reference' => $decision->roleReference,
            'required_liberal_art_code' => $decision->requiredLiberalArt->value,
            'evaluation_id' => $decision->evaluationId,
            'personal_authority_active' => $decision->personalAuthorityActive,
            'competence_gate_passed' => $decision->competenceGatePassed,
            'other_competencies_passed' => $decision->otherCompetenciesPassed,
            'permission_validated' => $decision->permissionValidated,
            'gate_outcome' => $decision->gateOutcome,
            'checked_at' => $decision->checkedAt->format('Y-m-d H:i:s.u'),
        ]);

        if ($inserted !== true) {
            throw new RuntimeException('Zápis výsledku vstupnej brány oprávnenia O_prav zlyhalo.');
        }
    }
}
