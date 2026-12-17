<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final class BudgetChangePolicy
{
    public function requiresApproval(
        int $currentBudget,
        int $requestedBudget
    ): bool {
        if ($currentBudget <= 0 || $requestedBudget <= 0) {
            throw new InvalidArgumentException(
                'Budgets must be positive integers.'
            );
        }

        $increase = $requestedBudget - $currentBudget;

        if ($increase <= 0) {
            return false;
        }

        return $increase > intdiv($currentBudget, 5)
            || $increase >= 50_000;
    }
}
