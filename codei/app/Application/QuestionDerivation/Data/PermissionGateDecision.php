<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Data;

use DateTimeImmutable;
use RuntimeException;

final readonly class PermissionGateDecision
{
    public const OUTCOME_GRANTED = 'GRANTED';
    public const OUTCOME_BLOCKED_PERSONAL_AUTHORITY = 'BLOCKED_PERSONAL_AUTHORITY';
    public const OUTCOME_BLOCKED_NO_EVALUATION = 'BLOCKED_NO_EVALUATION';
    public const OUTCOME_BLOCKED_NO_REALIZATION = 'BLOCKED_NO_REALIZATION';
    public const OUTCOME_BLOCKED_OTHER_COMPETENCIES = 'BLOCKED_OTHER_COMPETENCIES';

    public function __construct(
        public string $gateCheckReference,
        public string $actorReference,
        public string $roleReference,
        public LiberalArt $requiredLiberalArt,
        public ?int $evaluationId,
        public int $personalAuthorityActive,
        public int $competenceGatePassed,
        public int $otherCompetenciesPassed,
        public int $permissionValidated,
        public string $gateOutcome,
        public DateTimeImmutable $checkedAt,
    ) {
        foreach ([
            'gate_check_reference' => $this->gateCheckReference,
            'actor_reference' => $this->actorReference,
            'role_reference' => $this->roleReference,
        ] as $field => $value) {
            if ($value === '' || mb_strlen($value) > 191) {
                throw new RuntimeException($field . ' musí mať 1 až 191 znakov.');
            }
        }

        foreach ([
            'personal_authority_active' => $this->personalAuthorityActive,
            'competence_gate_passed' => $this->competenceGatePassed,
            'other_competencies_passed' => $this->otherCompetenciesPassed,
            'permission_validated' => $this->permissionValidated,
        ] as $field => $value) {
            if (! in_array($value, [0, 1], true)) {
                throw new RuntimeException($field . ' musí byť 0 alebo 1.');
            }
        }

        $allowedOutcomes = [
            self::OUTCOME_GRANTED,
            self::OUTCOME_BLOCKED_PERSONAL_AUTHORITY,
            self::OUTCOME_BLOCKED_NO_EVALUATION,
            self::OUTCOME_BLOCKED_NO_REALIZATION,
            self::OUTCOME_BLOCKED_OTHER_COMPETENCIES,
        ];

        if (! in_array($this->gateOutcome, $allowedOutcomes, true)) {
            throw new RuntimeException('Neplatný gate_outcome: ' . $this->gateOutcome);
        }
    }

    public function isGranted(): bool
    {
        return $this->permissionValidated === 1 && $this->gateOutcome === self::OUTCOME_GRANTED;
    }
}
