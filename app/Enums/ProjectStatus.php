<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case WaitingSelection = 'waiting_selection';
    case Submitted = 'submitted';
    case Editing = 'editing';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::WaitingSelection => 'Menunggu pilihan',
            self::Submitted => 'Sudah dipilih',
            self::Editing => 'Sedang diedit',
            self::Done => 'Selesai',
        };
    }
} 