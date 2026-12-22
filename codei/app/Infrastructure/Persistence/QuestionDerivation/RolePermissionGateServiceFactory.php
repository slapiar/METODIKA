<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\QuestionDerivation;

use App\Application\QuestionDerivation\RolePermissionGateService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

final class RolePermissionGateServiceFactory
{
    public static function fromDefaultConnection(): RolePermissionGateService
    {
        return self::fromConnection(Database::connect());
    }

    public static function fromConnection(BaseConnection $db): RolePermissionGateService
    {
        return new RolePermissionGateService(
            new ActorProfileEvaluationRepository($db),
            new RolePermissionGateRepository($db),
            new DatabaseTransactionBoundary($db),
        );
    }
}
