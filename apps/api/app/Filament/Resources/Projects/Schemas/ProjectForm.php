<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('key')
                    ->required()
                    ->maxLength(10)
                    ->regex('/^[A-Za-z][A-Za-z0-9]*$/')
                    ->unique(ignoreRecord: true)
                    ->helperText('Short code for task IDs, e.g. TL → TL-12. Letters and digits.')
                    ->dehydrateStateUsing(fn (?string $state): string => strtoupper((string) $state)),
                Textarea::make('description')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(ProjectStatus::class)
                    ->default(ProjectStatus::Active)
                    ->required(),
                Select::make('owner_id')
                    ->label('Owner')
                    ->relationship('owner', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('members')
                    ->relationship('members', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->helperText('The owner is always a member.')
                    // Plain sync would drop the owner if they aren't picked here.
                    ->saveRelationshipsUsing(function (Project $record, ?array $state): void {
                        $ids = collect($state ?? [])->map(fn ($id) => (int) $id);
                        if ($record->owner_id) {
                            $ids->push($record->owner_id);
                        }
                        $record->members()->sync($ids->unique()->mapWithKeys(fn (int $id) => [
                            $id => ['role' => $id === $record->owner_id ? 'owner' : 'member'],
                        ])->all());
                    })
                    ->columnSpanFull(),
                DatePicker::make('start_date'),
                DatePicker::make('due_date')
                    ->afterOrEqual('start_date'),
            ]);
    }
}
