<?php

declare(strict_types=1);

use App\Tests\Behat\BudgetChangeContext;
use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withSuite(
                (new Suite('budget_change'))
                    ->withPaths('%paths.base%/features')
                    ->withContexts(BudgetChangeContext::class)
            )
    );
