<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\BudgetChangePolicy;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class BudgetChangeController
{
    #[Route(
        '/api/budget-change/decision',
        name: 'budget_change_decision',
        methods: ['GET']
    )]
    public function __invoke(
        Request $request,
        BudgetChangePolicy $policy
    ): JsonResponse {
        $parameters = $request->query->all();

        $currentBudget = $this->parseBudget(
            $parameters['current'] ?? null
        );

        $requestedBudget = $this->parseBudget(
            $parameters['requested'] ?? null
        );

        if ($currentBudget === null || $requestedBudget === null) {
            return new JsonResponse(
                ['error' => 'Budgets must be positive integers.'],
                400
            );
        }

        return new JsonResponse([
            'requiresApproval' => $policy->requiresApproval(
                $currentBudget,
                $requestedBudget
            ),
        ]);
    }

    private function parseBudget(mixed $value): ?int
    {
        if (
            !is_string($value)
            || preg_match('/^[1-9][0-9]*$/D', $value) !== 1
        ) {
            return null;
        }

        $budget = filter_var($value, FILTER_VALIDATE_INT);

        return $budget === false ? null : $budget;
    }
}
