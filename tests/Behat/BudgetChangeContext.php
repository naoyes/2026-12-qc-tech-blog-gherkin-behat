<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Kernel;
use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use Behat\Step\When;
use Behat\Step\Then;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class BudgetChangeContext implements Context
{
    private ?Kernel $kernel = null;
    private ?string $currentBudget = null;
    private ?Response $response = null;

    #[Given('/^現在の月額広告予算は(-?[0-9]+(?:\.[0-9]+)?)円である$/u')]
    public function currentBudgetIs(string $budget): void
    {
        $this->currentBudget = $budget;
    }

    #[Given('現在の月額広告予算が指定されていない')]
    public function currentBudgetIsNotSpecified(): void
    {
        $this->currentBudget = null;
    }

    #[When('/^月額広告予算を(-?[0-9]+(?:\.[0-9]+)?)円に変更する判定を求める$/u')]
    public function requestBudgetChangeDecision(string $budget): void
    {
        $this->requestDecision($budget);
    }

    #[When('変更後予算を指定せずに判定を求める')]
    public function requestDecisionWithoutRequestedBudget(): void
    {
        $this->requestDecision(null);
    }

    #[Then('/^上長の承認が(必要|不要)と判定される$/u')]
    public function approvalIsDecided(string $decision): void
    {
        $this->assertJsonResponse(
            200,
            ['requiresApproval' => $decision === '必要']
        );
    }

    #[Then('判定要求は拒否される')]
    public function decisionRequestIsRejected(): void
    {
        $this->assertJsonResponse(
            400,
            ['error' => 'Budgets must be positive integers.']
        );
    }

    #[AfterScenario]
    public function tearDown(): void
    {
        $this->kernel?->shutdown();
    }

    private function requestDecision(?string $requestedBudget): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();

        $client = $this->kernel->getContainer()->get('test.client');

        $parameters = [];

        if ($this->currentBudget !== null) {
            $parameters['current'] = $this->currentBudget;
        }

        if ($requestedBudget !== null) {
            $parameters['requested'] = $requestedBudget;
        }

        $client->request(
            'GET',
            '/api/budget-change/decision?' . http_build_query($parameters)
        );

        $this->response = $client->getResponse();
    }

    private function assertJsonResponse(
        int $expectedStatusCode,
        array $expectedData
    ): void {
        if ($this->response === null) {
            throw new LogicException('No response received.');
        }

        $actualStatusCode = $this->response->getStatusCode();

        if ($actualStatusCode !== $expectedStatusCode) {
            throw new RuntimeException(
                sprintf(
                    'Expected HTTP %d, got %d.',
                    $expectedStatusCode,
                    $actualStatusCode
                )
            );
        }

        if ($this->response->headers->get('content-type') !== 'application/json') {
            throw new RuntimeException('Expected application/json.');
        }

        $data = json_decode(
            $this->response->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if ($data !== $expectedData) {
            throw new RuntimeException(
                sprintf(
                    'Expected response: %s. Actual response: %s',
                    json_encode($expectedData, JSON_THROW_ON_ERROR),
                    $this->response->getContent()
                )
            );
        }
    }
}
