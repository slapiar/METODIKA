<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Contracts;

use App\Application\QuestionDerivation\Data\ActorProfileArtEvaluation;
use App\Application\QuestionDerivation\Data\LiberalArt;
use DateTimeImmutable;

interface ActorProfileEvaluationPort
{
    public function findLatestValid(
        string $actorReference,
        LiberalArt $liberalArt,
        DateTimeImmutable $at,
    ): ?ActorProfileArtEvaluation;

    public function saveEvaluation(ActorProfileArtEvaluation $evaluation): int;
}
