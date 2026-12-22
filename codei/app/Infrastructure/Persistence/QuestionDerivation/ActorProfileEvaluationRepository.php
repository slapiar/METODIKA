<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\QuestionDerivation;

use App\Application\QuestionDerivation\Contracts\ActorProfileEvaluationPort;
use App\Application\QuestionDerivation\Data\ActorProfileArtEvaluation;
use App\Application\QuestionDerivation\Data\LiberalArt;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use RuntimeException;

final class ActorProfileEvaluationRepository implements ActorProfileEvaluationPort
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function fromDefaultConnection(): self
    {
        return new self(Database::connect());
    }

    public function findLatestValid(
        string $actorReference,
        LiberalArt $liberalArt,
        DateTimeImmutable $at,
    ): ?ActorProfileArtEvaluation {
        $timestamp = $this->formatDateTime($at);

        $row = $this->db->query(
            <<<'SQL'
SELECT id,
       evaluation_reference,
       actor_reference,
       cycle_reference,
       liberal_art_code,
       predisposition_value,
       realization_value,
       evidence_reference,
       validated_by_authority_reference,
       valid_from,
       valid_until,
       evaluated_at
  FROM actor_profile_art_evaluations
 WHERE actor_reference = ?
   AND liberal_art_code = ?
   AND valid_from <= ?
   AND (valid_until IS NULL OR valid_until >= ?)
 ORDER BY evaluated_at DESC, id DESC
 LIMIT 1
SQL,
            [$actorReference, $liberalArt->value, $timestamp, $timestamp],
        )->getRowArray();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function saveEvaluation(ActorProfileArtEvaluation $evaluation): int
    {
        $inserted = $this->db->table('actor_profile_art_evaluations')->insert([
            'evaluation_reference' => $evaluation->evaluationReference,
            'actor_reference' => $evaluation->actorReference,
            'cycle_reference' => $evaluation->cycleReference,
            'liberal_art_code' => $evaluation->liberalArt->value,
            'sss_coordinate' => $evaluation->liberalArt->sssCoordinate(),
            'predisposition_value' => $evaluation->predispositionValue,
            'realization_value' => $evaluation->realizationValue,
            'competence_confirmed' => $evaluation->competenceConfirmed,
            'diagnostic_state' => $evaluation->diagnosticState->value,
            'evidence_reference' => $evaluation->evidenceReference,
            'validated_by_authority_reference' => $evaluation->validatedByAuthorityReference,
            'valid_from' => $this->formatDateTime($evaluation->validFrom),
            'valid_until' => $evaluation->validUntil !== null
                ? $this->formatDateTime($evaluation->validUntil)
                : null,
            'evaluated_at' => $this->formatDateTime($evaluation->evaluatedAt),
        ]);

        if ($inserted !== true) {
            throw new RuntimeException('Uloženie profilového hodnotenia v 7 umeniach zlyhalo.');
        }

        $insertId = (int) $this->db->insertID();
        if ($insertId < 1) {
            throw new RuntimeException('Po uložení profilového hodnotenia nebolo vrátené platné ID.');
        }

        return $insertId;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): ActorProfileArtEvaluation
    {
        return new ActorProfileArtEvaluation(
            evaluationReference: (string) $row['evaluation_reference'],
            actorReference: (string) $row['actor_reference'],
            cycleReference: (string) $row['cycle_reference'],
            liberalArt: LiberalArt::from((string) $row['liberal_art_code']),
            predispositionValue: (int) $row['predisposition_value'],
            realizationValue: (int) $row['realization_value'],
            evidenceReference: (string) $row['evidence_reference'],
            validatedByAuthorityReference: (string) $row['validated_by_authority_reference'],
            validFrom: new DateTimeImmutable((string) $row['valid_from']),
            validUntil: $row['valid_until'] !== null
                ? new DateTimeImmutable((string) $row['valid_until'])
                : null,
            evaluatedAt: new DateTimeImmutable((string) $row['evaluated_at']),
            id: (int) $row['id'],
        );
    }

    private function formatDateTime(DateTimeImmutable $dateTime): string
    {
        return $dateTime->format('Y-m-d H:i:s.u');
    }
}
