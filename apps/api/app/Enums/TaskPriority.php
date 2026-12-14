<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TaskPriority: string implements HasColor, HasLabel
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low => 'gray',
            self::Medium => 'info',
            self::High => 'warning',
            self::Urgent => 'danger',
        };
    }

    /**
     * Short badge text and colour name the web dashboard's deadline list uses.
     *
     * @return array{0: string, 1: string}
     */
    public function badge(): array
    {
        return match ($this) {
            self::Urgent, self::High => ['HIGH', 'red'],
            self::Medium => ['MED', 'yellow'],
            self::Low => ['LOW', 'blue'],
        };
    }
}
