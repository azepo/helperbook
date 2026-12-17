<?php

declare(strict_types=1);

namespace App\Planning;

/**
 * Le plan complet : lots, tickets, décisions, et ce qui s'en déduit
 * (état de chaque ticket, ce qui bloque, liens entre le logiciel et le langage Givre).
 */
final class Plan
{
    /** @var array<string, Lot> */
    private array $lots = [];

    /** @var array<string, Ticket> */
    private array $tickets = [];

    /**
     * @param  list<Lot>  $lots
     * @param  array<string, Decision>  $decisions
     * @param  string|null  $inProgressId  Ticket de la branche git courante (`feat/L0-02-…`).
     */
    public function __construct(
        array $lots,
        private readonly array $decisions = [],
        private readonly ?string $inProgressId = null,
    ) {
        usort($lots, fn (Lot $a, Lot $b): int => self::lotRank($a->id) <=> self::lotRank($b->id));

        foreach ($lots as $lot) {
            $this->lots[$lot->id] = $lot;
            foreach ($lot->tickets as $ticket) {
                $this->tickets[$ticket->id] = $ticket;
            }
        }
    }

    /** @return list<Lot> Le socle, puis le langage, puis les lots de fonctionnalités dans l'ordre. */
    public function lots(): array
    {
        return array_values($this->lots);
    }

    public function lot(string $id): ?Lot
    {
        return $this->lots[strtoupper($id)] ?? null;
    }

    public function ticket(string $id): ?Ticket
    {
        return $this->tickets[strtoupper($id)] ?? null;
    }

    public function lotOf(Ticket $ticket): Lot
    {
        return $this->lots[$ticket->lotId];
    }

    public function decision(string $id): ?Decision
    {
        return $this->decisions[$id] ?? null;
    }

    public function isLanguage(Ticket|Lot $item): bool
    {
        return $item instanceof Lot ? $item->isLanguage() : $this->lotOf($item)->isLanguage();
    }

    /** Un lot est terminé quand il est découpé et que tous ses tickets sont faits. */
    public function isComplete(Ticket|Lot $item): bool
    {
        if ($item instanceof Ticket) {
            return $item->done;
        }

        return $item->isSplit() && $this->doneCount($item) === count($item->tickets);
    }

    public function doneCount(Lot $lot): int
    {
        return count(array_filter($lot->tickets, fn (Ticket $ticket): bool => $ticket->done));
    }

    public function remainingDays(Lot $lot): float
    {
        return array_sum(array_map(
            fn (Ticket $ticket): float => $ticket->done ? 0.0 : $ticket->days(),
            $lot->tickets,
        ));
    }

    public function state(Ticket $ticket): TicketState
    {
        return match (true) {
            $ticket->done => TicketState::Done,
            $ticket->id === $this->inProgressId => TicketState::InProgress,
            $this->blockers($ticket) === [] => TicketState::Ready,
            default => TicketState::Blocked,
        };
    }

    /**
     * Ce que le ticket attend : ses propres dépendances et celles de son lot.
     *
     * @return list<Ticket|Lot>
     */
    public function prerequisites(Ticket $ticket): array
    {
        return $this->resolve($ticket->references->merge($this->lotOf($ticket)->references), $ticket->lotId);
    }

    /** @return list<Ticket|Lot> */
    public function lotPrerequisites(Lot $lot): array
    {
        return $this->resolve($lot->references, $lot->id);
    }

    /** @return list<Ticket|Lot> Les prérequis pas encore terminés. */
    public function blockers(Ticket $ticket): array
    {
        return array_values(array_filter(
            $this->prerequisites($ticket),
            fn (Ticket|Lot $item): bool => ! $this->isComplete($item),
        ));
    }

    /** @return list<Ticket> Les tickets qui citent celui-ci dans « Dépend de ». */
    public function dependents(Ticket $ticket): array
    {
        return array_values(array_filter(
            $this->tickets,
            fn (Ticket $other): bool => in_array($ticket->id, $other->references->tickets, true),
        ));
    }

    /** @return list<Ticket> */
    public function ready(): array
    {
        return array_values(array_filter(
            $this->tickets,
            fn (Ticket $ticket): bool => $this->state($ticket) === TicketState::Ready,
        ));
    }

    public function inProgress(): ?Ticket
    {
        $ticket = $this->inProgressId === null ? null : $this->ticket($this->inProgressId);

        return $ticket !== null && ! $ticket->done ? $ticket : null;
    }

    /** @return list<Decision> Les décisions citées par le ticket ou par son lot. */
    public function decisionsFor(Ticket $ticket): array
    {
        $ids = $ticket->references->merge($this->lotOf($ticket)->references)->decisions;

        return array_values(array_filter(array_map(fn (string $id): ?Decision => $this->decision($id), $ids)));
    }

    /**
     * Les décisions à trancher, avec les lots et les tickets non terminés qui les attendent.
     *
     * @return list<array{decision: Decision, waiting: list<Ticket|Lot>}>
     */
    public function pendingDecisions(): array
    {
        $pending = [];
        $add = function (string $id, Ticket|Lot $item) use (&$pending): void {
            $decision = $this->decision($id);
            if ($decision !== null && ! $decision->decided && ! $this->isComplete($item)) {
                $pending[$id] ??= ['decision' => $decision, 'waiting' => []];
                $pending[$id]['waiting'][] = $item;
            }
        };

        foreach ($this->lots as $lot) {
            foreach ($lot->references->decisions as $id) {
                $add($id, $lot);
            }
            foreach ($lot->tickets as $ticket) {
                foreach ($ticket->references->decisions as $id) {
                    $add($id, $ticket);
                }
            }
        }

        ksort($pending, SORT_NATURAL);

        return array_values($pending);
    }

    /**
     * Les dépendances qui traversent la frontière entre le logiciel et le langage Givre,
     * dans un sens ou dans l'autre.
     *
     * @return list<array{waiting: Ticket|Lot, prerequisite: Ticket|Lot}>
     */
    public function crossLinks(): array
    {
        $links = [];
        foreach ($this->lots as $lot) {
            foreach ($this->lotPrerequisites($lot) as $prerequisite) {
                if ($this->isLanguage($prerequisite) !== $lot->isLanguage()) {
                    $links[] = ['waiting' => $lot, 'prerequisite' => $prerequisite];
                }
            }
            foreach ($lot->tickets as $ticket) {
                foreach ($this->resolve($ticket->references, $lot->id) as $prerequisite) {
                    if ($this->isLanguage($prerequisite) !== $lot->isLanguage()) {
                        $links[] = ['waiting' => $ticket, 'prerequisite' => $prerequisite];
                    }
                }
            }
        }

        return $links;
    }

    /**
     * Les références qui ne correspondent à rien : faute de frappe, ticket renommé, décision absente.
     *
     * @return list<array{source: string, reference: string}>
     */
    public function unknownReferences(): array
    {
        $unknown = [];
        $check = function (string $source, References $references) use (&$unknown): void {
            foreach ($references->tickets as $id) {
                if (! isset($this->tickets[$id])) {
                    $unknown[] = ['source' => $source, 'reference' => $id];
                }
            }
            foreach ($references->lots as $id) {
                if (! isset($this->lots[$id])) {
                    $unknown[] = ['source' => $source, 'reference' => 'lot '.$id];
                }
            }
            foreach ($this->decisions === [] ? [] : $references->decisions as $id) {
                if (! isset($this->decisions[$id])) {
                    $unknown[] = ['source' => $source, 'reference' => $id];
                }
            }
        };

        foreach ($this->lots as $lot) {
            $check('lot '.$lot->id, $lot->references);
            foreach ($lot->tickets as $ticket) {
                $check($ticket->id, $ticket->references);
            }
        }

        return $unknown;
    }

    /** @return list<Ticket|Lot> */
    private function resolve(References $references, string $ownLotId): array
    {
        $items = [];
        foreach ($references->tickets as $id) {
            if (isset($this->tickets[$id])) {
                $items[$id] = $this->tickets[$id];
            }
        }
        foreach ($references->lots as $id) {
            if ($id !== $ownLotId && isset($this->lots[$id])) {
                $items['lot '.$id] = $this->lots[$id];
            }
        }

        return array_values($items);
    }

    private static function lotRank(string $id): float
    {
        return $id === 'G' ? 0.5 : (float) $id;
    }
}
