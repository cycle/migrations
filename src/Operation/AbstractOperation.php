<?php

declare(strict_types=1);

namespace Cycle\Migrations\Operation;

use Cycle\Migrations\OperationInterface;

abstract class AbstractOperation implements OperationInterface
{
    /**
     * @param non-empty-string $table
     */
    public function __construct(protected string $table) {}

    /**
     * @return non-empty-string
     */
    #[\Override]
    public function getTable(): string
    {
        return $this->table;
    }
}
