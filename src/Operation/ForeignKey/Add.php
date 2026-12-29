<?php

declare(strict_types=1);

namespace Cycle\Migrations\Operation\ForeignKey;

use Cycle\Database\ForeignKeyInterface;
use Cycle\Migrations\CapsuleInterface;
use Cycle\Migrations\Exception\Operation\ForeignKeyException;
use Cycle\Migrations\Operation\Traits\OptionsTrait;

final class Add extends ForeignKey
{
    use OptionsTrait;

    /**
     * @param non-empty-string $table
     * @param array<non-empty-string> $columns
     * @param non-empty-string $foreignTable
     * @param array<non-empty-string> $foreignKeys
     */
    public function __construct(
        string $table,
        array $columns,
        private string $foreignTable,
        private array $foreignKeys,
        array $options,
    ) {
        $this->options = $options;
        parent::__construct($table, $columns);
    }

    #[\Override]
    public function execute(CapsuleInterface $capsule): void
    {
        $schema = $capsule->getSchema($this->getTable());

        if ($schema->hasForeignKey($this->columns)) {
            throw new ForeignKeyException(
                "Unable to add foreign key '{$schema->getName()}'.({$this->columnNames()}), "
                . 'foreign key already exists',
            );
        }

        $foreignSchema = $capsule->getSchema($this->foreignTable);

        if ($this->foreignTable !== $this->table && !$foreignSchema->exists()) {
            throw new ForeignKeyException(
                "Unable to add foreign key '{$schema->getName()}'.'{$this->columnNames()}', "
                . "foreign table '{$this->foreignTable}' does not exists",
            );
        }

        foreach ($this->foreignKeys as $fk) {
            if ($this->foreignTable !== $this->table && !$foreignSchema->hasColumn($fk)) {
                throw new ForeignKeyException(
                    "Unable to add foreign key '{$schema->getName()}'.'{$this->columnNames()}',"
                    . " foreign column '{$this->foreignTable}'.'{$fk}' does not exists",
                );
            }
        }

        $onDelete = $this->rule('delete');
        $onUpdate = $this->rule('update');

        $foreignKey = $schema->foreignKey($this->columns, $this->getOption('indexCreate', true))->references(
            $this->foreignTable,
            $this->foreignKeys,
        );

        if ($this->hasOption('name')) {
            $foreignKey->setName($this->getOption('name'));
        }

        $foreignKey->onDelete($onDelete);
        $foreignKey->onUpdate($onUpdate);
    }

    /**
     * @return non-empty-string
     */
    private function rule(string $option): string
    {
        $rule = $this->getOption($option, ForeignKeyInterface::NO_ACTION);
        // We are allowing both formats "NO_ACTION" and "NO ACTION".
        $rule = \is_string($rule) ? \str_replace('_', ' ', $rule) : '';
        if ($rule === '') {
            throw new ForeignKeyException(
                "Unable to add foreign key '{$this->getTable()}'.({$this->columnNames()}), "
                . "the {$option} rule must be a non-empty string",
            );
        }

        return $rule;
    }
}
