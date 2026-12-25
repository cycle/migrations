<?php

declare(strict_types=1);

namespace Cycle\Migrations\Tests\Unit;

use Cycle\Migrations\Capsule;
use Cycle\Migrations\Exception\Operation\ForeignKeyException;
use Cycle\Migrations\Exception\Operation\TableException;
use Cycle\Migrations\TableBlueprint;
use Cycle\Testing\Database\Memory;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class OperationErrorsTest
{
    private Capsule $capsule;

    #[BeforeTest]
    public function connect(): void
    {
        $this->capsule = new Capsule(Memory::database('secondary'));
    }

    public function creatingAnExistingTableNamesTheDatabase(): never
    {
        $this->blueprint('users')->addColumn('id', 'primary')->create();

        Expect::exception(TableException::class)
            ->withMessage("Unable to create table 'secondary'.'users', table already exists");

        $this->blueprint('users')->create();
    }

    public function creatingATableWithoutColumnsNamesTheDatabase(): never
    {
        Expect::exception(TableException::class)
            ->withMessage("Unable to create table 'secondary'.'users', no columns were added");

        $this->blueprint('users')->create();
    }

    public function droppingAMissingTableNamesTheDatabase(): never
    {
        Expect::exception(TableException::class)
            ->withMessage("Unable to drop table 'secondary'.'users', table does not exists");

        $this->blueprint('users')->drop();
    }

    public function updatingAMissingTableNamesTheDatabase(): never
    {
        Expect::exception(TableException::class)
            ->withMessage("Unable to update table 'secondary'.'users', no table exists");

        $this->blueprint('users')->update();
    }

    public function renamingAMissingTableNamesTheDatabase(): never
    {
        Expect::exception(TableException::class)
            ->withMessage("Unable to rename table 'secondary'.'users', table does not exists");

        $this->blueprint('users')->rename('people');
    }

    public function renamingToAnExistingTableNamesTheDatabase(): never
    {
        $this->blueprint('users')->addColumn('id', 'primary')->create();
        $this->blueprint('people')->addColumn('id', 'primary')->create();

        Expect::exception(TableException::class)
            ->withMessage("Unable to rename table 'secondary'.'users', table 'people' already exists");

        $this->blueprint('users')->rename('people');
    }

    public function settingPrimaryKeysOfAnExistingTableNamesTheDatabase(): never
    {
        $this->blueprint('users')->addColumn('id', 'primary')->create();

        Expect::exception(TableException::class)
            ->withMessage("Unable to set primary keys for table 'secondary'.'users', table already exists");

        $this->blueprint('users')->setPrimaryKeys(['id'])->update();
    }

    #[DataSet(['delete', ''], 'empty delete rule')]
    #[DataSet(['update', ['CASCADE']], 'array as the update rule')]
    #[DataSet(['delete', null], 'null delete rule')]
    public function addedForeignKeyRefusesARuleThatIsNotANonEmptyString(string $option, mixed $rule): never
    {
        $this->blueprint('users')->addColumn('id', 'primary')->create();

        Expect::exception(ForeignKeyException::class)->withMessage(
            "Unable to add foreign key 'posts'.(user_id), the {$option} rule must be a non-empty string",
        );

        $this->blueprint('posts')
            ->addColumn('id', 'primary')
            ->addColumn('user_id', 'integer')
            ->addForeignKey(['user_id'], 'users', ['id'], [$option => $rule])
            ->create();
    }

    #[DataSet(['update', ''], 'empty update rule')]
    #[DataSet(['delete', 1], 'integer as the delete rule')]
    public function alteredForeignKeyRefusesARuleThatIsNotANonEmptyString(string $option, mixed $rule): never
    {
        $this->blueprint('users')->addColumn('id', 'primary')->create();
        $this->blueprint('posts')
            ->addColumn('id', 'primary')
            ->addColumn('user_id', 'integer')
            ->addForeignKey(['user_id'], 'users', ['id'])
            ->create();

        Expect::exception(ForeignKeyException::class)->withMessage(
            "Unable to alter foreign key 'posts'.(user_id), the {$option} rule must be a non-empty string",
        );

        $this->blueprint('posts')
            ->alterForeignKey(['user_id'], 'users', ['id'], [$option => $rule])
            ->update();
    }

    private function blueprint(string $table): TableBlueprint
    {
        return new TableBlueprint($this->capsule, $table);
    }
}
