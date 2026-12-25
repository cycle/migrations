<?php

declare(strict_types=1);

use Cycle\Testing\Config;

return Config::forPackage('cycle/migrations', root: __DIR__)
    ->unit('tests/Unit')
    // MariaDB runs the MySQL driver, so it takes the MySQL folder too.
    ->feature('tests/Feature', folders: ['mariadb' => 'MySQL'])
    ->regression('tests/Regression')
    ->build();
