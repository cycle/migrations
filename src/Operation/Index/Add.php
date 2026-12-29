<?php

declare(strict_types=1);

namespace Cycle\Migrations\Operation\Index;

use Cycle\Migrations\CapsuleInterface;
use Cycle\Migrations\Exception\Operation\IndexException;
use Cycle\Migrations\Operation\Traits\OptionsTrait;

final class Add extends Index
{
    use OptionsTrait;

    /**
     * @param non-empty-string $table
     * @param array<non-empty-string> $columns
     */
    public function __construct(string $table, array $columns, array $options = [])
    {
        $this->options = $options;
        parent::__construct($table, $columns);
    }

    #[\Override]
    public function execute(CapsuleInterface $capsule): void
    {
        $schema = $capsule->getSchema($this->getTable());

        if ($schema->hasIndex($this->columns)) {
            $columns = \implode(',', $this->columns);
            throw new IndexException(
                "Unable to create index '{$schema->getName()}'.({$columns}), index already exists",
            );
        }

        $schema->index($this->columns)->unique(
            $this->getOption('unique', false),
        );

        if ($this->hasOption('name')) {
            $schema->index($this->columns)->setName($this->getOption('name'));
        }
    }
}
