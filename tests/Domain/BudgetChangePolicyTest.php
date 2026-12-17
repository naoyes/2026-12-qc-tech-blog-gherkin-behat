<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\BudgetChangePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BudgetChangePolicyTest extends TestCase
{
    #[DataProvider('approvalDecisionCases')]
    public function testRequiresApproval(
        int $currentBudget,
        int $requestedBudget,
        bool $expected
    ): void {
        $policy = new BudgetChangePolicy();

        self::assertSame(
            $expected,
            $policy->requiresApproval($currentBudget, $requestedBudget)
        );
    }

    public static function approvalDecisionCases(): iterable
    {
        yield '減額' => [100_000, 90_000, false];
        yield '据え置き' => [100_000, 100_000, false];
        yield '少額の増額' => [100_000, 110_000, false];
        yield 'ちょうど20%の増額' => [100_000, 120_000, false];
        yield '20%を超える増額' => [100_000, 120_001, true];
        yield '50,000円未満の増額' => [300_000, 349_999, false];
        yield 'ちょうど50,000円の増額' => [300_000, 350_000, true];
        yield '両方の承認条件に該当' => [100_000, 160_000, true];
        yield '整数で割り切れない増額率の境界' => [100_001, 120_002, true];
    }
}
