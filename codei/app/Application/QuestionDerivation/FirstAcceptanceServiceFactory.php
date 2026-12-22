    public static function fromConnection(BaseConnection $db): FirstAcceptanceService
    {
        $transactions = new DatabaseTransactionBoundary($db);

        return new FirstAcceptanceService(
            new RequestReferenceRepository($db),
            new DerivationHistoryRepository($db),
            $transactions,
            new RolePermissionGateService(
                new ActorProfileEvaluationRepository($db),
                new RolePermissionGateRepository($db),
                $transactions,
            ),
        );
    }
