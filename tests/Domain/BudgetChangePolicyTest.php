<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\BudgetChangePolicy;
use PHPUnit\Framework\TestCase;

final class BudgetChangePolicyTest extends TestCase
{
    public function testApprovalIsNotRequiredForExactlyTwentyPercentIncrease(): void
    {
        $policy = new BudgetChangePolicy();

        self::assertFalse(
            $policy->requiresApproval(100_000, 120_000)
        );
    }

    public function testApprovalIsRequiredForMoreThanTwentyPercentIncrease(): void
    {
        $policy = new BudgetChangePolicy();

        self::assertTrue(
            $policy->requiresApproval(100_000, 120_001)
        );
    }

    public function testApprovalIsNotRequiredForIncreaseBelowFiftyThousandYen(): void
    {
        $policy = new BudgetChangePolicy();

        self::assertFalse(
            $policy->requiresApproval(300_000, 349_999)
        );
    }

    public function testApprovalIsRequiredForIncreaseOfFiftyThousandYen(): void
    {
        $policy = new BudgetChangePolicy();

        self::assertTrue(
            $policy->requiresApproval(300_000, 350_000)
        );
    }
}
