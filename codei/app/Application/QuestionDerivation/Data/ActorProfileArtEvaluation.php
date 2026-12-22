<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Data;

use DateTimeImmutable;
use RuntimeException;

final readonly class ActorProfileArtEvaluation
{
    public readonly int $competenceConfirmed;
    public readonly ProfileDiagnosticState $diagnosticState;

    public function __construct(
        public string $evaluationReference,
        public string $actorReference,
        public string $cycleReference,
        public LiberalArt $liberalArt,
        public int $predispositionValue,
        public int $realizationValue,
        public string $evidenceReference,
        public string $validatedByAuthorityReference,
        public DateTimeImmutable $validFrom,
        public ?DateTimeImmutable $validUntil,
        public DateTimeImmutable $evaluatedAt,
        public ?int $id = null,
    ) {
        foreach ([
            'evaluation_reference' => $this->evaluationReference,
            'actor_reference' => $this->actorReference,
            'cycle_reference' => $this->cycleReference,
            'evidence_reference' => $this->evidenceReference,
            'validated_by_authority_reference' => $this->validatedByAuthorityReference,
        ] as $field => $value) {
            if ($value === '' || mb_strlen($value) > 191) {
                throw new RuntimeException($field . ' musí mať 1 až 191 znakov.');
            }
        }

        if (! in_array($this->predispositionValue, [0, 1], true)) {
            throw new RuntimeException('predisposition_value musí byť 0 alebo 1.');
        }

        if (! in_array($this->realizationValue, [0, 1], true)) {
            throw new RuntimeException('realization_value musí byť 0 alebo 1.');
        }

        if ($this->validUntil !== null && $this->validUntil < $this->validFrom) {
            throw new RuntimeException('valid_until nesmie byť skoršie ako valid_from.');
        }

        $this->diagnosticState = ProfileDiagnosticState::fromBinary(
            $this->predispositionValue,
            $this->realizationValue,
        );
        $this->competenceConfirmed = $this->diagnosticState->isCompetenceConfirmed() ? 1 : 0;
    }

    public function isValidAt(DateTimeImmutable $at): bool
    {
        if ($at < $this->validFrom) {
            return false;
        }

        if ($this->validUntil !== null && $at > $this->validUntil) {
            return false;
        }

        return true;
    }
}
