<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BudgetChangeControllerTest extends WebTestCase
{
    #[DataProvider('approvalDecisionCases')]
    public function testBudgetChangeDecision(
        int $currentBudget,
        int $requestedBudget,
        bool $expected
    ): void {
        $client = static::createClient();

        $query = http_build_query([
            'current' => $currentBudget,
            'requested' => $requestedBudget,
        ]);

        $client->request(
            'GET',
            '/api/budget-change/decision?' . $query
        );

        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame(
            'content-type',
            'application/json'
        );

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            ['requiresApproval' => $expected],
            $response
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

    #[DataProvider('invalidRequestCases')]
    public function testRejectsInvalidRequest(array $parameters): void
    {
        $client = static::createClient();

        $client->request(
            'GET',
            '/api/budget-change/decision?' . http_build_query($parameters)
        );

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame(
            'content-type',
            'application/json'
        );

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            ['error' => 'Budgets must be positive integers.'],
            $response
        );
    }

    public static function invalidRequestCases(): iterable
    {
        yield '現在予算の欠落' => [
            ['requested' => 100_000],
        ];

        yield '変更後予算の欠落' => [
            ['current' => 100_000],
        ];

        yield '現在予算が0円' => [
            ['current' => 0, 'requested' => 100_000],
        ];

        yield '変更後予算が0円' => [
            ['current' => 100_000, 'requested' => 0],
        ];

        yield '現在予算が負数' => [
            ['current' => -1, 'requested' => 100_000],
        ];

        yield '変更後予算が負数' => [
            ['current' => 100_000, 'requested' => -1],
        ];

        yield '小数' => [
            ['current' => '100000.5', 'requested' => 120_000],
        ];

        yield '数値以外の文字列' => [
            ['current' => 'abc', 'requested' => 120_000],
        ];

        yield '先頭に0がある数値' => [
            ['current' => '0100000', 'requested' => 120_000],
        ];

        yield '整数型の表現範囲を超える値' => [
            ['current' => (string) PHP_INT_MAX . '0', 'requested' => 120_000],
        ];

        yield '配列' => [
            ['current' => [100_000], 'requested' => 120_000],
        ];
    }

    public function testRejectsUnsupportedHttpMethod(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/budget-change/decision?current=100000&requested=120000'
        );

        self::assertResponseStatusCodeSame(405);
    }
}
