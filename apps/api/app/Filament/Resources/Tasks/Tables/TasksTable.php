<?php

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TasksTable
{
    /**
     * @param  bool  $withProject  false inside a project's Tasks tab
     */
    public static function configure(Table $table, bool $withProject = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['project', 'assignee']))
            ->defaultSort('updated_at', 'desc')
            ->columns(array_values(array_filter([
                TextColumn::make('code')
                    ->label('ID')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('number', $direction)),
                TextColumn::make('title')
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                $withProject ? TextColumn::make('project.name')
                    ->sortable()
                    ->toggleable() : null,
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('priority')
                    ->badge()
                    ->sortable(),
                TextColumn::make('story_points')
                    ->label('Points')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->placeholder('Unassigned'),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])))
            ->filters(array_values(array_filter([
                $withProject ? SelectFilter::make('project')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload() : null,
                SelectFilter::make('status')->options(TaskStatus::class)->multiple(),
                SelectFilter::make('type')->options(TaskType::class),
                SelectFilter::make('priority')->options(TaskPriority::class),
                SelectFilter::make('assignee')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload(),
            ])))
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
