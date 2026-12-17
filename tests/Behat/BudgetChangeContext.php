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

    #[Given('/^現在の月額広告予算は([0-9]+)円である$/u')]
    public function currentBudgetIs(string $budget): void
    {
        $this->currentBudget = $budget;
    }

    #[When('/^月額広告予算を([0-9]+)円に変更する判定を求める$/u')]
    public function requestBudgetChangeDecision(string $budget): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();

        $client = $this->kernel->getContainer()->get('test.client');

        $query = http_build_query([
            'current' => $this->currentBudget,
            'requested' => $budget,
        ]);

        $client->request(
            'GET',
            '/api/budget-change/decision?' . $query
        );

        $this->response = $client->getResponse();
    }


    #[Then('/^上長の承認が(必要|不要)と判定される$/u')]
    public function approvalIsDecided(string $decision): void
    {
        if ($this->response === null) {
            throw new LogicException('No response received.');
        }

        if ($this->response->getStatusCode() !== 200) {
            throw new RuntimeException('Expected HTTP 200.');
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

        $expected = $decision === '必要';

        if ($data !== ['requiresApproval' => $expected]) {
            throw new RuntimeException(
                sprintf(
                    'Expected approval decision: %s. Actual response: %s',
                    $decision,
                    $this->response->getContent()
                )
            );
        }
    }

    #[AfterScenario]
    public function tearDown(): void
    {
        $this->kernel?->shutdown();
    }
}
