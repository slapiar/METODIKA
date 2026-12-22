<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Contracts;

use App\Application\QuestionDerivation\Data\PermissionGateDecision;

interface RolePermissionGatePort
{
    public function recordGateCheck(
        PermissionGateDecision $decision,
        ?int $runId = null,
    ): void;
}
