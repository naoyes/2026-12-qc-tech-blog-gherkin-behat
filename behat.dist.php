<?php

declare(strict_types=1);

use App\Tests\Behat\BudgetChangeContext;
use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;

require_once __DIR__ . '/tests/bootstrap.php';

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withSuite(
                (new Suite('budget_change'))
                    ->withPaths('%paths.base%/features')
                    ->withContexts(BudgetChangeContext::class)
            )
    );
