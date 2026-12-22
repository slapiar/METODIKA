<?php

declare(strict_types=1);

namespace App\Commands;

use App\Application\QuestionDerivation\Data\ActorProfileArtEvaluation;
use App\Application\QuestionDerivation\Data\InitialDerivationRun;
use App\Application\QuestionDerivation\Data\LiberalArt;
use App\Application\QuestionDerivation\Data\PermissionGateDecision;
use App\Application\QuestionDerivation\Data\ProfileDiagnosticState;
use App\Application\QuestionDerivation\Data\ReservationResult;
use App\Infrastructure\Persistence\QuestionDerivation\ActorProfileEvaluationRepository;
use App\Infrastructure\Persistence\QuestionDerivation\FirstAcceptanceServiceFactory;
use App\Infrastructure\Persistence\QuestionDerivation\RolePermissionGateServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

final class VerifyRolePermissionGate extends BaseCommand
{
    protected $group = 'METODIKA';
    protected $name = 'metodika:verify-role-permission-gate';
    protected $description = 'Bez trvalých dát overí scenáre brány O_prav (Pd, Rz, A_os, expirácia) a väzbu na FirstAcceptanceService.';
    protected $usage = 'metodika:verify-role-permission-gate';

    public function run(array $params)
    {
        $db = null;
        $evalRefs = [];
        $gateRefs = [];
        $requestRefs = [];

        try {
            $db = Database::connect();
            $token = bin2hex(random_bytes(8));
            $now = new DateTimeImmutable('now');
            $validFrom = $now->modify('-1 hour');
            $prefix = 'verify-rpg-' . $token;

            if (! $db->transBegin()) {
                throw new RuntimeException('Nadradenú testovaciu transakciu sa nepodarilo začať.');
            }

            try {
                $evalRepo = new ActorProfileEvaluationRepository($db);
                $gateService = RolePermissionGateServiceFactory::fromConnection($db);
                $acceptanceService = FirstAcceptanceServiceFactory::fromConnection($db);

                // Príprava profilových hodnotení (Pd, Rž)
                $s1Eval = new ActorProfileArtEvaluation(
                    evaluationReference: $prefix . '-eval-1',
                    actorReference: $prefix . '-actor-s1',
                    cycleReference: $prefix . '-cycle',
                    liberalArt: LiberalArt::GRAMMAR,
                    predispositionValue: 1,
                    realizationValue: 1,
                    evidenceReference: $prefix . '-ev-1',
                    validatedByAuthorityReference: $prefix . '-auth',
                    validFrom: $validFrom,
                    validUntil: null,
                    evaluatedAt: $now,
                );
                $evalRefs[] = $s1Eval->evaluationReference;
                $s1EvalId = $evalRepo->saveEvaluation($s1Eval);
                $this->assertTrue(
                    $s1Eval->diagnosticState === ProfileDiagnosticState::MATURE_PREDISPOSITION,
                    'Stav (1,1) musí byť MATURE_PREDISPOSITION.',
                );

                $s2Eval = new ActorProfileArtEvaluation(
                    evaluationReference: $prefix . '-eval-2',
                    actorReference: $prefix . '-actor-s2',
                    cycleReference: $prefix . '-cycle',
                    liberalArt: LiberalArt::ARITHMETIC,
                    predispositionValue: 0,
                    realizationValue: 1,
                    evidenceReference: $prefix . '-ev-2',
                    validatedByAuthorityReference: $prefix . '-auth',
                    validFrom: $validFrom,
                    validUntil: null,
                    evaluatedAt: $now,
                );
                $evalRefs[] = $s2Eval->evaluationReference;
                $evalRepo->saveEvaluation($s2Eval);
                $this->assertTrue(
                    $s2Eval->diagnosticState === ProfileDiagnosticState::DEVELOPED_COMPETENCE,
                    'Stav (0,1) musí byť DEVELOPED_COMPETENCE.',
                );

                $s3Eval = new ActorProfileArtEvaluation(
                    evaluationReference: $prefix . '-eval-3',
                    actorReference: $prefix . '-actor-s3',
                    cycleReference: $prefix . '-cycle',
                    liberalArt: LiberalArt::RHETORIC,
                    predispositionValue: 1,
                    realizationValue: 0,
                    evidenceReference: $prefix . '-ev-3',
                    validatedByAuthorityReference: $prefix . '-auth',
                    validFrom: $validFrom,
                    validUntil: null,
                    evaluatedAt: $now,
                );
                $evalRefs[] = $s3Eval->evaluationReference;
                $evalRepo->saveEvaluation($s3Eval);
                $this->assertTrue(
                    $s3Eval->diagnosticState === ProfileDiagnosticState::UNPROCESSED_TALENT,
                    'Stav (1,0) musí byť UNPROCESSED_TALENT.',
                );

                $s4Eval = new ActorProfileArtEvaluation(
                    evaluationReference: $prefix . '-eval-4',
                    actorReference: $prefix . '-actor-s4',
                    cycleReference: $prefix . '-cycle',
                    liberalArt: LiberalArt::MUSIC,
                    predispositionValue: 0,
                    realizationValue: 0,
                    evidenceReference: $prefix . '-ev-4',
                    validatedByAuthorityReference: $prefix . '-auth',
                    validFrom: $validFrom,
                    validUntil: null,
                    evaluatedAt: $now,
                );
                $evalRefs[] = $s4Eval->evaluationReference;
                $evalRepo->saveEvaluation($s4Eval);
                $this->assertTrue(
                    $s4Eval->diagnosticState === ProfileDiagnosticState::OUT_OF_DOMAIN,
                    'Stav (0,0) musí byť OUT_OF_DOMAIN.',
                );

                $expiredEval = new ActorProfileArtEvaluation(
                    evaluationReference: $prefix . '-eval-exp',
                    actorReference: $prefix . '-actor-exp',
                    cycleReference: $prefix . '-cycle',
                    liberalArt: LiberalArt::GEOMETRY,
                    predispositionValue: 1,
                    realizationValue: 1,
                    evidenceReference: $prefix . '-ev-exp',
                    validatedByAuthorityReference: $prefix . '-auth',
                    validFrom: $now->modify('-2 days'),
                    validUntil: $now->modify('-1 day'),
                    evaluatedAt: $now->modify('-2 days'),
                );
                $evalRefs[] = $expiredEval->evaluationReference;
                $evalRepo->saveEvaluation($expiredEval);

                // Scenár 1: (1, 1) + A_os=1 + ostatné=1 -> GRANTED
                $gateRefs[] = $ref = $prefix . '-gate-1';
                $d1 = $gateService->evaluateForRole($ref, $s1Eval->actorReference, 'AUT-01', LiberalArt::GRAMMAR, 1, 1, $now);
                $this->assertDecision('Scenár 1 (1,1)', $d1, true, 1, 1, PermissionGateDecision::OUTCOME_GRANTED, $s1EvalId);

                // Scenár 2: (0, 1) + A_os=1 + ostatné=1 -> GRANTED
                $gateRefs[] = $ref = $prefix . '-gate-2';
                $d2 = $gateService->evaluateForRole($ref, $s2Eval->actorReference, 'AUT-01', LiberalArt::ARITHMETIC, 1, 1, $now);
                $this->assertDecision('Scenár 2 (0,1)', $d2, true, 1, 1, PermissionGateDecision::OUTCOME_GRANTED);

                // Scenár 3: (1, 0) + A_os=1 + ostatné=1 -> BLOCKED_NO_REALIZATION
                $gateRefs[] = $ref = $prefix . '-gate-3';
                $d3 = $gateService->evaluateForRole($ref, $s3Eval->actorReference, 'AUT-01', LiberalArt::RHETORIC, 1, 1, $now);
                $this->assertDecision('Scenár 3 (1,0)', $d3, false, 0, 0, PermissionGateDecision::OUTCOME_BLOCKED_NO_REALIZATION);

                // Scenár 4: (0, 0) + A_os=1 + ostatné=1 -> BLOCKED_NO_REALIZATION
                $gateRefs[] = $ref = $prefix . '-gate-4';
                $d4 = $gateService->evaluateForRole($ref, $s4Eval->actorReference, 'AUT-01', LiberalArt::MUSIC, 1, 1, $now);
                $this->assertDecision('Scenár 4 (0,0)', $d4, false, 0, 0, PermissionGateDecision::OUTCOME_BLOCKED_NO_REALIZATION);

                // Scenár 5: A_os=0 aj pri platnom (1, 1) -> BLOCKED_PERSONAL_AUTHORITY
                $gateRefs[] = $ref = $prefix . '-gate-5';
                $d5 = $gateService->evaluateForRole($ref, $s1Eval->actorReference, 'AUT-01', LiberalArt::GRAMMAR, 0, 1, $now);
                $this->assertDecision('Scenár 5 (A_os=0)', $d5, false, 0, 1, PermissionGateDecision::OUTCOME_BLOCKED_PERSONAL_AUTHORITY, $s1EvalId);

                // Scenár 6a: Chýbajúce hodnotenie -> BLOCKED_NO_EVALUATION
                $gateRefs[] = $ref = $prefix . '-gate-6a';
                $d6a = $gateService->evaluateForRole($ref, $prefix . '-actor-none', 'AUT-01', LiberalArt::ASTRONOMY, 1, 1, $now);
                $this->assertDecision('Scenár 6a (chýba)', $d6a, false, 0, 0, PermissionGateDecision::OUTCOME_BLOCKED_NO_EVALUATION, null, true);

                // Scenár 6b: Expirované hodnotenie -> BLOCKED_NO_EVALUATION
                $gateRefs[] = $ref = $prefix . '-gate-6b';
                $d6b = $gateService->evaluateForRole($ref, $expiredEval->actorReference, 'AUT-01', LiberalArt::GEOMETRY, 1, 1, $now);
                $this->assertDecision('Scenár 6b (expirované)', $d6b, false, 0, 0, PermissionGateDecision::OUTCOME_BLOCKED_NO_EVALUATION, null, true);

                // Scenár 7: Ostatné kompetencie = 0 pri platnom (1, 1) -> BLOCKED_OTHER_COMPETENCIES
                $gateRefs[] = $ref = $prefix . '-gate-7';
                $d7 = $gateService->evaluateForRole($ref, $s1Eval->actorReference, 'AUT-01', LiberalArt::GRAMMAR, 1, 0, $now);
                $this->assertDecision('Scenár 7 (ostatné=0)', $d7, false, 0, 1, PermissionGateDecision::OUTCOME_BLOCKED_OTHER_COMPETENCIES, $s1EvalId);

                // Scenár 8a: FirstAcceptanceService zablokuje beh pri (1, 0)
                $blockedRun = $this->makeRun($prefix . '-blocked', $s3Eval->actorReference, $now);
                $requestRefs[] = $blockedRun->requestReference;
                $gateRefs[] = $blockedGateRef = $prefix . '-gate-8a';
                $resBlocked = $acceptanceService->acceptWithPermissionGate(
                    hash('sha256', $blockedRun->requestSourceSnapshot),
                    $blockedRun,
                    $blockedGateRef,
                    'AUT-01',
                    LiberalArt::RHETORIC,
                    1,
                    1,
                );
                $this->assertDecision('Scenár 8a (accept blok)', $resBlocked['gate'], false, 0, 0, PermissionGateDecision::OUTCOME_BLOCKED_NO_REALIZATION);
                $this->assertTrue($resBlocked['reservation'] === null, 'Zablokovaný beh nesmie vytvoriť rezerváciu.');

                // Scenár 8b: FirstAcceptanceService založí beh pri (1, 1)
                $allowedRun = $this->makeRun($prefix . '-allowed', $s1Eval->actorReference, $now);
                $requestRefs[] = $allowedRun->requestReference;
                $gateRefs[] = $allowedGateRef = $prefix . '-gate-8b';
                $resAllowed = $acceptanceService->acceptWithPermissionGate(
                    hash('sha256', $allowedRun->requestSourceSnapshot),
                    $allowedRun,
                    $allowedGateRef,
                    'AUT-01',
                    LiberalArt::GRAMMAR,
                    1,
                    1,
                );
                $this->assertDecision('Scenár 8b (accept povolený)', $resAllowed['gate'], true, 1, 1, PermissionGateDecision::OUTCOME_GRANTED, $s1EvalId);
                $this->assertTrue(
                    $resAllowed['reservation'] !== null && $resAllowed['reservation']->outcome === ReservationResult::CREATED,
                    'Povolený beh musí vytvoriť rezerváciu RESERVATION_CREATED.',
                );

                // Overenie auditnej stopy pred rollbackom
                $this->assertCounts($db, $evalRefs, $gateRefs, $requestRefs, 5, 10, 1);
            } finally {
                $db->transRollback();
            }

            // Overenie čistoty databázy po rollbacku
            $this->assertCounts($db, $evalRefs, $gateRefs, $requestRefs, 0, 0, 0);

            CLI::newLine();
            CLI::write('Verifikácia úspešná: všetkých 10 kontrol prešlo a po rollbacku nezostali v databáze žiadne testovacie riadky.', 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            CLI::error('Verifikácia brány O_prav zlyhala: ' . $exception->getMessage());

            return EXIT_ERROR;
        } finally {
            if ($db instanceof BaseConnection) {
                $this->emergencyCleanup($db, $evalRefs, $gateRefs, $requestRefs);
            }
        }
    }

    private function assertDecision(
        string $label,
        PermissionGateDecision $decision,
        bool $expectedGranted,
        int $expectedValidated,
        int $expectedCompetence,
        string $expectedOutcome,
        ?int $expectedEvalId = null,
        bool $assertEvalIdIsNull = false,
    ): void {
        $ok = $decision->isGranted() === $expectedGranted
            && $decision->permissionValidated === $expectedValidated
            && $decision->competenceGatePassed === $expectedCompetence
            && $decision->gateOutcome === $expectedOutcome
            && ($expectedEvalId === null || $decision->evaluationId === $expectedEvalId)
            && (! $assertEvalIdIsNull || $decision->evaluationId === null);

        if (! $ok) {
            throw new RuntimeException(sprintf(
                '%s zlyhal: granted=%s validated=%d competence=%d outcome=%s evaluation_id=%s',
                $label,
                $decision->isGranted() ? 'true' : 'false',
                $decision->permissionValidated,
                $decision->competenceGatePassed,
                $decision->gateOutcome,
                $decision->evaluationId === null ? 'null' : (string) $decision->evaluationId,
            ));
        }

        CLI::write(sprintf('%-30s OK  outcome=%s', $label, $decision->gateOutcome), 'green');
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    }

    private function makeRun(string $suffix, string $actorReference, DateTimeImmutable $startedAt): InitialDerivationRun
    {
        return new InitialDerivationRun(
            derivationReference: 'der-' . $suffix,
            requestReference: 'req-' . $suffix,
            responseTargetReference: 'resp-' . $suffix,
            requestSourceSnapshot: 'snapshot-' . $suffix,
            sourceQuestionReference: 'q-' . $suffix,
            derivationSubjectReference: 'subj-' . $suffix,
            purposeSnapshot: 'verifikacia-brany-oprav',
            contextSnapshot: 'trivium-quadrivium',
            scopeSnapshot: 'aut-01',
            domainTermReferences: ['term-a-' . $suffix, 'term-b-' . $suffix],
            actorReference: $actorReference,
            authorityContextSnapshot: 'verifikacia-a-os',
            runMode: 'PARTIAL_RUN_WITH_ATOMIC_GATE',
            startedAt: $startedAt,
        );
    }

    /**
     * @param list<string> $evalRefs
     * @param list<string> $gateRefs
     * @param list<string> $requestRefs
     */
    private function assertCounts(
        BaseConnection $db,
        array $evalRefs,
        array $gateRefs,
        array $requestRefs,
        int $expectedEvals,
        int $expectedGates,
        int $expectedReservations,
    ): void {
        $evalCount = (int) $db->table('actor_profile_art_evaluations')
            ->whereIn('evaluation_reference', $evalRefs)
            ->countAllResults();
        $gateCount = (int) $db->table('role_permission_gate_checks')
            ->whereIn('gate_check_reference', $gateRefs)
            ->countAllResults();
        $resCount = (int) $db->table('question_derivation_request_reservations')
            ->whereIn('request_reference', $requestRefs)
            ->countAllResults();

        if ($evalCount !== $expectedEvals || $gateCount !== $expectedGates || $resCount !== $expectedReservations) {
            throw new RuntimeException(sprintf(
                'Neočakávané počty: evaluations=%d/%d, gate_checks=%d/%d, reservations=%d/%d.',
                $evalCount,
                $expectedEvals,
                $gateCount,
                $expectedGates,
                $resCount,
                $expectedReservations,
            ));
        }
    }

    /**
     * @param list<string> $evalRefs
     * @param list<string> $gateRefs
     * @param list<string> $requestRefs
     */
    private function emergencyCleanup(
        BaseConnection $db,
        array $evalRefs,
        array $gateRefs,
        array $requestRefs,
    ): void {
        try {
            $db->transRollback();
            $db->transRollback();
            $db->resetTransStatus();

            if ($gateRefs !== []) {
                $db->table('role_permission_gate_checks')->whereIn('gate_check_reference', $gateRefs)->delete();
            }

            if ($evalRefs !== []) {
                $db->table('actor_profile_art_evaluations')->whereIn('evaluation_reference', $evalRefs)->delete();
            }

            if ($requestRefs !== []) {
                $runRows = $db->table('question_derivation_runs')
                    ->select('id')
                    ->whereIn('request_reference', $requestRefs)
                    ->get()
                    ->getResultArray();
                $runIds = array_map(static fn (array $row): int => (int) $row['id'], $runRows);

                if ($runIds !== []) {
                    $db->table('question_derivation_run_domain_terms')->whereIn('run_id', $runIds)->delete();
                    $db->table('question_derivation_runs')->whereIn('id', $runIds)->delete();
                }

                $db->table('question_derivation_request_reservations')->whereIn('request_reference', $requestRefs)->delete();
            }
        } catch (Throwable $cleanupException) {
            CLI::error('Núdzové čistenie testovacích dát zlyhalo: ' . $cleanupException->getMessage());
        }
    }
}
