<?php

declare(strict_types=1);

namespace App\Planning;

/** Où en est un ticket, calculé à partir de sa case à cocher, de ses dépendances et de la branche git. */
enum TicketState
{
    case Done;
    case InProgress;
    case Ready;
    case Blocked;

    public function symbol(): string
    {
        return match ($this) {
            self::Done => '✓',
            self::InProgress => '▶',
            self::Ready => '○',
            self::Blocked => '✗',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Done => 'fait',
            self::InProgress => 'en cours',
            self::Ready => 'faisable',
            self::Blocked => 'bloqué',
        };
    }

    /** Nom de la classe Mermaid utilisée pour colorer le nœud. */
    public function mermaidClass(): string
    {
        return match ($this) {
            self::Done => 'done',
            self::InProgress => 'progress',
            self::Ready => 'ready',
            self::Blocked => 'blocked',
        };
    }
}
