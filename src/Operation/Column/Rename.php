<?php

declare(strict_types=1);

namespace Cycle\Migrations\Operation\Column;

use Cycle\Migrations\CapsuleInterface;
use Cycle\Migrations\Exception\Operation\ColumnException;
use Cycle\Migrations\Operation\AbstractOperation;

final class Rename extends AbstractOperation
{
    /**
     * @param non-empty-string $table
     * @param non-empty-string $name
     * @param non-empty-string $newName
     */
    public function __construct(string $table, private string $name, private string $newName)
    {
        parent::__construct($table);
    }

    #[\Override]
    public function execute(CapsuleInterface $capsule): void
    {
        $schema = $capsule->getSchema($this->getTable());

        if (!$schema->hasColumn($this->name)) {
            throw new ColumnException(
                "Unable to rename column '{$schema->getName()}'.'{$this->name}', column does not exists",
            );
        }

        if ($schema->hasColumn($this->newName)) {
            throw new ColumnException(
                \sprintf(
                    "Unable to rename column '%s'.'%s', column '%s' already exists",
                    $schema->getName(),
                    $this->name,
                    $this->newName,
                ),
            );
        }

        //Declaring column
        $schema->renameColumn($this->name, $this->newName);
    }
}
