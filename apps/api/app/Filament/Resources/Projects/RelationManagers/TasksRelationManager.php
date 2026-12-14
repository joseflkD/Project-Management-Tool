<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Resources\Tasks\Schemas\TaskForm;
use App\Filament\Resources\Tasks\Tables\TasksTable;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * The Tasks tab on a project's edit page.
 */
class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    public function form(Schema $schema): Schema
    {
        return TaskForm::configure($schema, withProject: false);
    }

    public function table(Table $table): Table
    {
        return TasksTable::configure($table, withProject: false)
            ->recordTitleAttribute('title')
            ->headerActions([
                CreateAction::make(),
            ])
            ->pushRecordActions([
                DeleteAction::make(),
            ]);
    }
}
