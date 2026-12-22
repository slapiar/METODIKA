<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation;

use App\Application\QuestionDerivation\Contracts\DerivationHistoryPort;
use App\Application\QuestionDerivation\Contracts\RequestReferenceRepositoryPort;
use App\Application\QuestionDerivation\Contracts\TransactionBoundaryPort;
use App\Application\QuestionDerivation\Data\InitialDerivationRun;
use App\Application\QuestionDerivation\Data\LiberalArt;
use App\Application\QuestionDerivation\Data\PermissionGateDecision;
use App\Application\QuestionDerivation\Data\ReservationResult;
use RuntimeException;

final readonly class FirstAcceptanceService
{
    public function __construct(
        private RequestReferenceRepositoryPort $requestReferences,
        private DerivationHistoryPort $history,
        private TransactionBoundaryPort $transactions,
        private ?RolePermissionGateService $permissionGate = null,
    ) {
    }

    public function accept(
        string $payloadFingerprint,
        InitialDerivationRun $run,
    ): ReservationResult {
        return $this->transactions->run(function () use ($payloadFingerprint, $run): ReservationResult {
            $reservation = $this->requestReferences->reserveFirstAcceptance(
                $run->requestReference,
                $payloadFingerprint,
                $run->derivationReference,
                $run->startedAt,
            );

            if ($reservation->outcome === ReservationResult::ALREADY_EXISTS) {
                return $reservation;
            }

            if ($reservation->outcome !== ReservationResult::CREATED) {
                throw new RuntimeException('Neznámy výsledok rezervácie prvého prijatia.');
            }

            $this->history->createInitialRun($run);

            return $reservation;
        });
    }

    /**
     * Spustí vstupnú bránu O_práv pred založením profilového/rolového behu.
     * Ak brána vráti O_práv = 0, beh sa nezaloží a vráti sa rozhodnutie brány.
     *
     * @return array{gate: PermissionGateDecision, reservation: ?ReservationResult}
     */
    public function acceptWithPermissionGate(
        string $payloadFingerprint,
        InitialDerivationRun $run,
        string $gateCheckReference,
        string $roleReference,
        LiberalArt $requiredLiberalArt,
        int $personalAuthorityActive,
        int $otherCompetenciesPassed,
    ): array {
        if ($this->permissionGate === null) {
            throw new RuntimeException('RolePermissionGateService nie je v FirstAcceptanceService nakonfigurovaný.');
        }

        $decision = $this->permissionGate->evaluateForRole(
            gateCheckReference: $gateCheckReference,
            actorReference: $run->actorReference,
            roleReference: $roleReference,
            requiredLiberalArt: $requiredLiberalArt,
            personalAuthorityActive: $personalAuthorityActive,
            otherCompetenciesPassed: $otherCompetenciesPassed,
            checkedAt: $run->startedAt,
        );

        if (! $decision->isGranted()) {
            return [
                'gate' => $decision,
                'reservation' => null,
            ];
        }

        $reservation = $this->accept($payloadFingerprint, $run);

        return [
            'gate' => $decision,
            'reservation' => $reservation,
        ];
    }
}
