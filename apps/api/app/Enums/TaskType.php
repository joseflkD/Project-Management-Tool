<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TaskType: string implements HasColor, HasLabel
{
    case Task = 'task';
    case Bug = 'bug';
    case Feature = 'feature';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Task => 'gray',
            self::Bug => 'danger',
            self::Feature => 'primary',
        };
    }
}
