<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Planning\Lot;
use App\Planning\MermaidGraph;
use App\Planning\Plan;
use App\Planning\PlanLoader;
use App\Planning\Ticket;
use App\Planning\TicketState;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;

class PlanStatusCommand extends Command
{
    protected $signature = 'plan:status
        {cible?* : Un lot (0, G, 1.1…) ou un ticket (L0-04, G-03) pour en voir le détail ; avec --mermaid, un ou plusieurs lots}
        {--mermaid : Écrit le graphe des dépendances en Markdown + Mermaid (lots 0 et G par défaut)}
        {--reste : Avec --mermaid, ne dessine pas les tickets faits}
        {--docs=docs : Dossier de la documentation, relatif à la racine du projet}';

    protected $description = 'Avancement du plan : lots, tickets faisables, liens entre le logiciel et Givre';

    private Plan $plan;

    public function handle(PlanLoader $loader): int
    {
        $docs = (string) $this->option('docs');
        $docsPath = str_starts_with($docs, '/') ? $docs : base_path($docs);

        if (! is_dir($docsPath.'/lots')) {
            $this->error("Dossier introuvable : {$docs}/lots");

            return self::FAILURE;
        }

        $this->plan = $loader->load($docsPath, $this->currentBranchTicket());
        $targets = array_map('strval', (array) $this->argument('cible'));

        if ($this->option('mermaid')) {
            return $this->mermaid($targets === [] ? ['0', 'G'] : $targets);
        }

        if (count($targets) > 1) {
            $this->error('Une seule cible à la fois, sauf avec --mermaid.');

            return self::FAILURE;
        }

        $target = $targets[0] ?? null;

        if ($target === null) {
            $this->summary($docs);

            return self::SUCCESS;
        }

        if ($ticket = $this->plan->ticket((string) $target)) {
            $this->ticketDetail($ticket, $docs);

            return self::SUCCESS;
        }

        if ($lot = $this->plan->lot((string) $target)) {
            $this->lotDetail($lot);

            return self::SUCCESS;
        }

        $this->error("Ni lot ni ticket : « {$target} ». Exemples : 0, G, 1.1, L0-04, G-03.");

        return self::FAILURE;
    }

    private function summary(string $docs): void
    {
        $lots = $this->plan->lots();
        $total = array_sum(array_map(fn (Lot $lot): int => count($lot->tickets), $lots));
        $done = array_sum(array_map(fn (Lot $lot): int => $this->plan->doneCount($lot), $lots));

        $this->newLine();
        $this->line(sprintf('<options=bold>HelperBook · avancement</>  %d/%d tickets faits', $done, $total));

        $this->table(
            ['Lot', 'Thème', 'Jalon', 'Avancement', 'Reste', 'État'],
            array_map(fn (Lot $lot): array => $this->lotRow($lot), $lots),
        );

        if ($current = $this->plan->inProgress()) {
            $this->line('<options=bold>En cours</> (branche git)');
            $this->line('  '.$this->ticketLine($current));
            $this->newLine();
        }

        $this->line('<options=bold>Faisables maintenant</> (toutes leurs dépendances sont faites)');
        $ready = $this->plan->ready();
        if ($ready === []) {
            $this->line('  aucun');
        }
        foreach ($ready as $ticket) {
            $this->line('  '.$this->ticketLine($ticket));
        }
        $this->newLine();

        $this->crossLinksSection();
        $this->pendingDecisionsSection();
        $this->unknownReferencesSection();

        $this->line(sprintf(
            '<fg=gray>Détail : php artisan plan:status 0 | G | L0-04 · graphe : --mermaid · source : %s/lots/*.md</>',
            $docs,
        ));
    }

    /** @return list<string> */
    private function lotRow(Lot $lot): array
    {
        $theme = Str::limit($lot->title, 42);
        if ($lot->isLanguage()) {
            $theme .= ' <fg=cyan>[Givre]</>';
        }
        if ($lot->reviewNote !== null) {
            $theme .= ' <fg=yellow>⚠ à revoir</>';
        }

        if (! $lot->isSplit()) {
            return [$lot->id, $theme, $lot->milestone ?? '', '<fg=gray>non découpé</>', '', ''];
        }

        $total = count($lot->tickets);
        $done = $this->plan->doneCount($lot);

        return [
            $lot->id,
            $theme,
            $lot->milestone ?? '',
            sprintf('%s %d/%d', $this->bar($done, $total), $done, $total),
            $done === $total ? '' : '~'.$this->days($this->plan->remainingDays($lot)).' j',
            $this->lotState($lot),
        ];
    }

    private function lotState(Lot $lot): string
    {
        $counts = [];
        foreach ($lot->tickets as $ticket) {
            $state = $this->plan->state($ticket);
            $counts[$state->name] = ($counts[$state->name] ?? 0) + 1;
        }

        if (($counts[TicketState::Done->name] ?? 0) === count($lot->tickets)) {
            return '<fg=green>terminé</>';
        }

        $parts = [];
        if (isset($counts[TicketState::InProgress->name])) {
            $parts[] = '<fg=blue>1 en cours</>';
        }
        if ($ready = $counts[TicketState::Ready->name] ?? 0) {
            $parts[] = sprintf('<fg=yellow>%d faisable%s</>', $ready, $ready > 1 ? 's' : '');
        }
        if ($blocked = $counts[TicketState::Blocked->name] ?? 0) {
            $parts[] = sprintf('%d bloqué%s', $blocked, $blocked > 1 ? 's' : '');
        }

        return implode(' · ', $parts);
    }

    private function crossLinksSection(): void
    {
        $this->line('<options=bold>Liens entre le logiciel et Givre</>');

        $rows = [];
        foreach ($this->plan->crossLinks() as ['waiting' => $waiting, 'prerequisite' => $prerequisite]) {
            $rows[] = [
                $this->plan->isLanguage($waiting) ? 'Givre attend le logiciel' : 'le logiciel attend Givre',
                $this->name($waiting, 38),
                $this->mark($prerequisite).' '.$this->name($prerequisite, 38),
            ];
        }

        if ($rows === []) {
            $this->line('  aucun');
            $this->newLine();

            return;
        }

        $this->table(['Sens', 'Qui attend', 'Prérequis'], $rows);
    }

    private function pendingDecisionsSection(): void
    {
        $pending = $this->plan->pendingDecisions();
        if ($pending === []) {
            return;
        }

        $this->line('<options=bold>Décisions à trancher</> (docs/decisions.md ; sans réponse, la proposition par défaut s\'applique)');
        foreach ($pending as ['decision' => $decision, 'waiting' => $waiting]) {
            $this->line(sprintf(
                '  <fg=yellow>%s</> %s → %s',
                $decision->id,
                Str::limit($decision->title, 50),
                implode(', ', array_map(fn (Ticket|Lot $item): string => $this->id($item), $waiting)),
            ));
        }
        $this->newLine();
    }

    private function unknownReferencesSection(): void
    {
        $unknown = $this->plan->unknownReferences();
        if ($unknown === []) {
            return;
        }

        $this->line('<fg=red;options=bold>Références inconnues</> (faute de frappe, ticket renommé ?)');
        foreach ($unknown as ['source' => $source, 'reference' => $reference]) {
            $this->line("  {$source} cite « {$reference} »");
        }
        $this->newLine();
    }

    private function lotDetail(Lot $lot): void
    {
        $this->newLine();
        $this->line(sprintf('<options=bold>Lot %s — %s</>%s', $lot->id, $lot->title, $lot->isLanguage() ? ' <fg=cyan>[Givre]</>' : ''));
        $this->detailLine('Objectif', $lot->objective);
        $this->detailLine('Jalon', $lot->milestone);
        if ($lot->reviewNote !== null) {
            $this->line('<fg=yellow>Statut   </> '.$lot->reviewNote);
        }
        $prerequisites = $this->plan->lotPrerequisites($lot);
        if ($prerequisites !== []) {
            $this->detailLine('Attend', implode(', ', array_map(
                fn (Ticket|Lot $item): string => $this->mark($item).' '.$this->id($item),
                $prerequisites,
            )).' (vaut pour tous les tickets du lot)');
        }

        if (! $lot->isSplit()) {
            $this->newLine();
            $this->line('Pas encore découpé en tickets (planification glissante, docs/methode.md § 5).');

            return;
        }

        $rows = [];
        foreach ($lot->tickets as $ticket) {
            $state = $this->plan->state($ticket);
            $rows[] = [
                $this->stateCell($state),
                $ticket->id,
                $ticket->size ?? '',
                Str::limit($ticket->title, 46),
                $state === TicketState::Done ? '' : implode(', ', array_map(
                    fn (Ticket|Lot $item): string => $this->id($item),
                    $this->plan->blockers($ticket),
                )),
                implode(', ', array_map(fn (Ticket $item): string => $item->id, $this->plan->dependents($ticket))),
            ];
        }

        $this->table(['État', 'Ticket', 'T.', 'Titre', 'Attend encore', 'Débloque'], $rows);
        $this->line(sprintf(
            '%d/%d faits · reste ~%s j · détail d\'un ticket : php artisan plan:status %s',
            $this->plan->doneCount($lot),
            count($lot->tickets),
            $this->days($this->plan->remainingDays($lot)),
            $lot->tickets[0]->id,
        ));
    }

    private function ticketDetail(Ticket $ticket, string $docs): void
    {
        $lot = $this->plan->lotOf($ticket);
        $state = $this->plan->state($ticket);

        $this->newLine();
        $this->line(sprintf('<options=bold>%s · %s</>  %s', $ticket->id, $ticket->title, $ticket->size ?? ''));
        $this->detailLine('Lot', sprintf('%s — %s%s', $lot->id, $lot->title, $lot->isLanguage() ? ' [Givre]' : ''));
        $this->detailLine('État', $this->stateCell($state));
        $this->detailLine('But', $ticket->goal);
        $this->detailLine('Accepté si', $ticket->acceptance);

        $this->newLine();
        $this->line('<options=bold>Attend</>');
        $prerequisites = $this->plan->prerequisites($ticket);
        if ($prerequisites === []) {
            $this->line('  rien');
        }
        foreach ($prerequisites as $item) {
            $this->line(sprintf('  %s %s', $this->mark($item), $this->name($item, 70)));
        }

        $this->line('<options=bold>Débloque</>');
        $dependents = $this->plan->dependents($ticket);
        if ($dependents === []) {
            $this->line('  aucun ticket ne le cite');
        }
        foreach ($dependents as $item) {
            $this->line('  '.$this->ticketLine($item));
        }

        $decisions = $this->plan->decisionsFor($ticket);
        if ($decisions !== []) {
            $this->line('<options=bold>Décisions</>');
            foreach ($decisions as $decision) {
                $this->line(sprintf(
                    '  %s %s %s',
                    $decision->decided ? '<fg=green>✓</>' : '<fg=yellow>?</>',
                    $decision->id,
                    $decision->title.($decision->decided ? '' : ' (à trancher)'),
                ));
            }
        }

        $this->newLine();
        $this->line(sprintf('<fg=gray>%s/%s:%d</>', $docs, $ticket->file, $ticket->line));
    }

    /** @param  list<string>  $targets */
    private function mermaid(array $targets): int
    {
        $lots = [];
        foreach ($targets as $target) {
            $lot = $this->plan->lot($target) ?? (($ticket = $this->plan->ticket($target)) ? $this->plan->lotOf($ticket) : null);
            if ($lot === null) {
                $this->error("Ni lot ni ticket : « {$target} ».");

                return self::FAILURE;
            }
            $lots[$lot->id] = $lot;
        }

        $markdown = (new MermaidGraph($this->plan))->render(array_values($lots), (bool) $this->option('reste'));
        foreach (explode("\n", rtrim($markdown, "\n")) as $line) {
            $this->output->writeln($line, OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }

    /** Ticket de la branche git courante, si elle suit la convention `feat/<ID>-…`. */
    private function currentBranchTicket(): ?string
    {
        $result = Process::path(base_path())->run('git branch --show-current');

        if (! $result->successful()) {
            return null;
        }

        return preg_match('#^feat/((?:L\d+(?:\.\d+)?|G)-\d+)\b#', trim($result->output()), $match) ? $match[1] : null;
    }

    private function ticketLine(Ticket $ticket): string
    {
        $line = sprintf(
            '%s <options=bold>%s</> %s %s <fg=gray>(lot %s)</>',
            $this->stateCell($this->plan->state($ticket)),
            str_pad($ticket->id, 8),
            $ticket->size ?? ' ',
            $ticket->title,
            $ticket->lotId,
        );

        foreach ($this->plan->decisionsFor($ticket) as $decision) {
            if (! $decision->decided) {
                $line .= " <fg=yellow>⚠ {$decision->id} à trancher</>";
            }
        }

        return $line;
    }

    private function stateCell(TicketState $state): string
    {
        $color = match ($state) {
            TicketState::Done => 'green',
            TicketState::InProgress => 'blue',
            TicketState::Ready => 'yellow',
            TicketState::Blocked => 'gray',
        };

        return sprintf('<fg=%s>%s %s</>', $color, $state->symbol(), $state->label());
    }

    private function mark(Ticket|Lot $item): string
    {
        return $this->plan->isComplete($item) ? '<fg=green>✓</>' : '<fg=red>✗</>';
    }

    private function id(Ticket|Lot $item): string
    {
        return $item instanceof Lot ? 'lot '.$item->id : $item->id;
    }

    private function name(Ticket|Lot $item, int $width): string
    {
        if ($item instanceof Ticket) {
            return Str::limit($item->id.' '.$item->title, $width);
        }

        $progress = $item->isSplit()
            ? sprintf(' (%d/%d)', $this->plan->doneCount($item), count($item->tickets))
            : ' (non découpé)';

        return Str::limit('lot '.$item->id.' '.$item->title, $width - mb_strlen($progress)).$progress;
    }

    private function detailLine(string $label, ?string $value): void
    {
        if ($value !== null && $value !== '') {
            $this->line(sprintf('<fg=gray>%s</> %s', mb_str_pad($label, 10), $value));
        }
    }

    private function bar(int $done, int $total, int $width = 10): string
    {
        $filled = $total === 0 ? 0 : (int) round($done / $total * $width);

        return '<fg=green>'.str_repeat('█', $filled).'</>'.str_repeat('░', $width - $filled);
    }

    private function days(float $days): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($days, 1, '.', ''), '0'), '.'));
    }
}
