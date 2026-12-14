<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class TaskForm
{
    /**
     * @param  bool  $withProject  false inside a project's Tasks tab, where the project is implied
     */
    public static function configure(Schema $schema, bool $withProject = true): Schema
    {
        return $schema
            ->components(array_values(array_filter([
                $withProject ? Select::make('project_id')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload()
                    ->required() : null,
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->rows(4)
                    ->columnSpanFull(),
                Select::make('type')
                    ->options(TaskType::class)
                    ->default(TaskType::Task)
                    ->required(),
                Select::make('status')
                    ->options(TaskStatus::class)
                    ->default(TaskStatus::Todo)
                    ->required(),
                Select::make('priority')
                    ->options(TaskPriority::class)
                    ->default(TaskPriority::Medium)
                    ->required(),
                TextInput::make('story_points')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100),
                Select::make('assignee_id')
                    ->label('Assignee')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('reporter_id')
                    ->label('Reporter')
                    ->relationship('reporter', 'name')
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->id()),
                DatePicker::make('due_date'),
            ])));
    }
}
