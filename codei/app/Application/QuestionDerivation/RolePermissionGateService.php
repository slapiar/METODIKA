<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation;

use App\Application\QuestionDerivation\Contracts\ActorProfileEvaluationPort;
use App\Application\QuestionDerivation\Contracts\RolePermissionGatePort;
use App\Application\QuestionDerivation\Contracts\TransactionBoundaryPort;
use App\Application\QuestionDerivation\Data\LiberalArt;
use App\Application\QuestionDerivation\Data\PermissionGateDecision;
use DateTimeImmutable;
use RuntimeException;

final readonly class RolePermissionGateService
{
    public function __construct(
        private ActorProfileEvaluationPort $evaluations,
        private RolePermissionGatePort $gateChecks,
        private TransactionBoundaryPort $transactions,
    ) {
    }

    public function evaluateForRole(
        string $gateCheckReference,
        string $actorReference,
        string $roleReference,
        LiberalArt $requiredLiberalArt,
        int $personalAuthorityActive,
        int $otherCompetenciesPassed,
        DateTimeImmutable $checkedAt,
        ?int $runId = null,
    ): PermissionGateDecision {
        if (! in_array($personalAuthorityActive, [0, 1], true)) {
            throw new RuntimeException('personal_authority_active musí byť 0 alebo 1.');
        }

        if (! in_array($otherCompetenciesPassed, [0, 1], true)) {
            throw new RuntimeException('other_competencies_passed musí byť 0 alebo 1.');
        }

        return $this->transactions->run(function () use (
            $gateCheckReference,
            $actorReference,
            $roleReference,
            $requiredLiberalArt,
            $personalAuthorityActive,
            $otherCompetenciesPassed,
            $checkedAt,
            $runId,
        ): PermissionGateDecision {
            $evaluation = $this->evaluations->findLatestValid(
                $actorReference,
                $requiredLiberalArt,
                $checkedAt,
            );

            $evaluationId = $evaluation?->id;

            if ($personalAuthorityActive === 0) {
                $decision = new PermissionGateDecision(
                    gateCheckReference: $gateCheckReference,
                    actorReference: $actorReference,
                    roleReference: $roleReference,
                    requiredLiberalArt: $requiredLiberalArt,
                    evaluationId: $evaluationId,
                    personalAuthorityActive: 0,
                    competenceGatePassed: $evaluation?->competenceConfirmed ?? 0,
                    otherCompetenciesPassed: $otherCompetenciesPassed,
                    permissionValidated: 0,
                    gateOutcome: PermissionGateDecision::OUTCOME_BLOCKED_PERSONAL_AUTHORITY,
                    checkedAt: $checkedAt,
                );

                $this->gateChecks->recordGateCheck($decision, $runId);

                return $decision;
            }

            if ($evaluation === null) {
                $decision = new PermissionGateDecision(
                    gateCheckReference: $gateCheckReference,
                    actorReference: $actorReference,
                    roleReference: $roleReference,
                    requiredLiberalArt: $requiredLiberalArt,
                    evaluationId: null,
                    personalAuthorityActive: 1,
                    competenceGatePassed: 0,
                    otherCompetenciesPassed: $otherCompetenciesPassed,
                    permissionValidated: 0,
                    gateOutcome: PermissionGateDecision::OUTCOME_BLOCKED_NO_EVALUATION,
                    checkedAt: $checkedAt,
                );

                $this->gateChecks->recordGateCheck($decision, $runId);

                return $decision;
            }

            if ($evaluation->competenceConfirmed !== 1) {
                $decision = new PermissionGateDecision(
                    gateCheckReference: $gateCheckReference,
                    actorReference: $actorReference,
                    roleReference: $roleReference,
                    requiredLiberalArt: $requiredLiberalArt,
                    evaluationId: $evaluationId,
                    personalAuthorityActive: 1,
                    competenceGatePassed: 0,
                    otherCompetenciesPassed: $otherCompetenciesPassed,
                    permissionValidated: 0,
                    gateOutcome: PermissionGateDecision::OUTCOME_BLOCKED_NO_REALIZATION,
                    checkedAt: $checkedAt,
                );

                $this->gateChecks->recordGateCheck($decision, $runId);

                return $decision;
            }

            if ($otherCompetenciesPassed !== 1) {
                $decision = new PermissionGateDecision(
                    gateCheckReference: $gateCheckReference,
                    actorReference: $actorReference,
                    roleReference: $roleReference,
                    requiredLiberalArt: $requiredLiberalArt,
                    evaluationId: $evaluationId,
                    personalAuthorityActive: 1,
                    competenceGatePassed: 1,
                    otherCompetenciesPassed: 0,
                    permissionValidated: 0,
                    gateOutcome: PermissionGateDecision::OUTCOME_BLOCKED_OTHER_COMPETENCIES,
                    checkedAt: $checkedAt,
                );

                $this->gateChecks->recordGateCheck($decision, $runId);

                return $decision;
            }

            $decision = new PermissionGateDecision(
                gateCheckReference: $gateCheckReference,
                actorReference: $actorReference,
                roleReference: $roleReference,
                requiredLiberalArt: $requiredLiberalArt,
                evaluationId: $evaluationId,
                personalAuthorityActive: 1,
                competenceGatePassed: 1,
                otherCompetenciesPassed: 1,
                permissionValidated: 1,
                gateOutcome: PermissionGateDecision::OUTCOME_GRANTED,
                checkedAt: $checkedAt,
            );

            $this->gateChecks->recordGateCheck($decision, $runId);

            return $decision;
        });
    }
}
