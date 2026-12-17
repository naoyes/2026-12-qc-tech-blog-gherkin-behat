<?php

declare(strict_types=1);

namespace App\Domain;

final class BudgetChangePolicy
{
    public function requiresApproval(
        int $currentBudget,
        int $requestedBudget
    ): bool {
        $increase = $requestedBudget - $currentBudget;

        return $increase > intdiv($currentBudget, 5)
            || $increase >= 50_000;
    }
}
