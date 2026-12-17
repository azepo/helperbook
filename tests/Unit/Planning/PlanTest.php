<?php

declare(strict_types=1);

namespace Tests\Unit\Planning;

use App\Planning\Lot;
use App\Planning\Plan;
use App\Planning\PlanParser;
use App\Planning\References;
use App\Planning\Ticket;
use App\Planning\TicketState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlanTest extends TestCase
{
    private const SOCLE = <<<'MD'
        # Lot 0 — Socle

        **Objectif** : une coquille.
        **Jalon** : M0 — ça tourne.

        ---

        ### L0-01 · Spike  `M`
        - [x] **But** : savoir si ça marche.
        - **Dépend de** : —

        ### L0-02 · Outillage `front`  `S`
        - [ ] **But** : la pile front.
        - **Accepté si** : `composer check` passe.
        - **Dépend de** : L0-01

        ### L0-03 · Fichier projet  `M`
        - [ ] **But** : un roman = un fichier.
        - **Dépend de** : L0-02 · **Décision** : [D-03](../decisions.md)
        MD;

    private const LANGAGE = <<<'MD'
        # Lot G — Langage Givre

        **Jalon** : MG — décrit en Givre.

        ---

        ### G-01 · Analyseur  `M`
        - [x] **But** : lire du Givre.
        - **Dépend de** : —

        ### G-02 · Générateur  `M`
        - [ ] **But** : générer.
        - **Dépend de** : G-01, L0-03 (connexion `project`)
        MD;

    private const FLOCON = <<<'MD'
        # Lot 1.1 — Assistant Flocon

        **Dépend de** : lot 0, G-02 (jalon MG).
        **Statut** : à revoir avant de commencer.

        ## Rappel de la méthode

        **Objectif** : ceci est dans une section, pas dans l'en-tête.

        ### L1.1-01 · Assistant  `M`
        - [ ] **But** : l'assistant.
        - **Dépend de** : lot 2
        MD;

    private const ECRIRE = <<<'MD'
        # Lot 2 — Écrire

        **Objectif** : rédiger.
        **Jalon** : M3. **Estimation** : 3 semaines.
        MD;

    private const DECISIONS = <<<'MD'
        # Décisions

        ## Décisions prises

        ### D-01 · NativePHP v2

        ## Décisions à trancher

        ### D-03 · Format projet — *proposé : oui*
        MD;

    public function test_a_lot_header_and_its_tickets_are_read(): void
    {
        $lot = (new PlanParser)->parseLot(self::SOCLE, 'lots/lot-0.md');

        $this->assertSame('0', $lot->id);
        $this->assertSame('Socle', $lot->title);
        $this->assertSame('une coquille.', $lot->objective);
        $this->assertSame('M0', $lot->milestone);
        $this->assertSame(['L0-01', 'L0-02', 'L0-03'], array_map(fn (Ticket $ticket) => $ticket->id, $lot->tickets));

        [$spike, $tooling, $project] = $lot->tickets;
        $this->assertTrue($spike->done);
        $this->assertFalse($tooling->done);
        $this->assertSame('Outillage front', $tooling->title);
        $this->assertSame('S', $tooling->size);
        $this->assertSame('composer check passe.', $tooling->acceptance);
        $this->assertSame(17, $project->line);
        $this->assertSame(['L0-02'], $project->references->tickets);
        $this->assertSame(['D-03'], $project->references->decisions);
    }

    public function test_the_lot_header_stops_at_the_first_section(): void
    {
        $lot = (new PlanParser)->parseLot(self::FLOCON, 'lots/lot-1-1.md');

        $this->assertNull($lot->objective);
        $this->assertSame('à revoir avant de commencer.', $lot->reviewNote);
        $this->assertSame(['0'], $lot->references->lots);
        $this->assertSame(['G-02'], $lot->references->tickets);
    }

    public function test_a_lot_without_tickets_is_not_split(): void
    {
        $lot = (new PlanParser)->parseLot(self::ECRIRE, 'lots/lot-2.md');

        $this->assertFalse($lot->isSplit());
        $this->assertSame('M3', $lot->milestone);
    }

    public function test_a_file_without_lot_heading_is_ignored(): void
    {
        $this->assertNull((new PlanParser)->parseLot("# Notes\n\n### L0-01 · x  `S`", 'lots/notes.md'));
    }

    public function test_decisions_are_decided_or_pending_according_to_their_section(): void
    {
        $decisions = (new PlanParser)->parseDecisions(self::DECISIONS);

        $this->assertTrue($decisions['D-01']->decided);
        $this->assertFalse($decisions['D-03']->decided);
        $this->assertSame('Format projet', $decisions['D-03']->title);
    }

    /** @return array<string, array{string, list<string>, list<string>, list<string>}> */
    public static function dependencyLines(): array
    {
        return [
            'rien' => ['—', [], [], []],
            'tickets' => ['G-01, L0-04 (connexion project)', ['G-01', 'L0-04'], [], []],
            'ticket de lot décimal' => ['L1.2-03, lot 1.1', ['L1.2-03'], ['1.1'], []],
            'plusieurs lots' => ['L1.5-02, lots 1.2 et 1.4', ['L1.5-02'], ['1.2', '1.4'], []],
            'lot puis ticket G' => ['lot 0, G-05 (jalon MG)', ['G-05'], ['0'], []],
            'commentaire ignoré' => ['L1.3-04, L1.5-03 (modèle Note). Si le lot 1.5 n\'est pas fait', ['L1.3-04', 'L1.5-03'], [], []],
            'décision après le point médian' => ['L1.2-03 · Décision : D-03. Media est réutilisé (L1.4-05).', ['L1.2-03'], [], ['D-03']],
            'décision seule' => ['D-06', [], [], ['D-06']],
            'point final' => ['lot 1.6.', [], ['1.6'], []],
        ];
    }

    /**
     * @param  list<string>  $tickets
     * @param  list<string>  $lots
     * @param  list<string>  $decisions
     */
    #[DataProvider('dependencyLines')]
    public function test_references_are_read_from_a_dependency_line(string $text, array $tickets, array $lots, array $decisions): void
    {
        $references = References::parse($text);

        $this->assertSame($tickets, $references->tickets);
        $this->assertSame($lots, $references->lots);
        $this->assertSame($decisions, $references->decisions);
    }

    public function test_ticket_states_follow_checkboxes_dependencies_and_the_git_branch(): void
    {
        $plan = $this->plan();

        $this->assertSame(TicketState::Done, $plan->state($plan->ticket('L0-01')));
        $this->assertSame(TicketState::Ready, $plan->state($plan->ticket('L0-02')));
        $this->assertSame(TicketState::Blocked, $plan->state($plan->ticket('L0-03')));
        $this->assertSame(['L0-02'], $this->ids($plan->blockers($plan->ticket('L0-03'))));

        $onBranch = $this->plan(inProgressId: 'L0-02');
        $this->assertSame(TicketState::InProgress, $onBranch->state($onBranch->ticket('L0-02')));
        $this->assertSame('L0-02', $onBranch->inProgress()?->id);
        $this->assertSame([], $this->ids($onBranch->ready()));
    }

    public function test_lot_dependencies_apply_to_every_ticket_of_the_lot(): void
    {
        $plan = $this->plan();

        $this->assertSame(['G-02', 'lot 2', 'lot 0'], $this->ids($plan->prerequisites($plan->ticket('L1.1-01'))));
    }

    public function test_a_lot_is_complete_only_when_split_and_all_its_tickets_are_done(): void
    {
        $plan = $this->plan();

        $this->assertFalse($plan->isComplete($plan->lot('0')));
        $this->assertFalse($plan->isComplete($plan->lot('2')));

        $done = new Plan([(new PlanParser)->parseLot(str_replace('[ ]', '[x]', self::SOCLE), 'lots/lot-0.md')]);
        $this->assertTrue($done->isComplete($done->lot('0')));
    }

    public function test_lots_are_ordered_socle_then_language_then_features(): void
    {
        $this->assertSame(['0', 'G', '1.1', '2'], array_map(fn (Lot $lot) => $lot->id, $this->plan()->lots()));
    }

    public function test_dependents_are_the_tickets_that_cite_a_ticket(): void
    {
        $plan = $this->plan();

        $this->assertSame(['G-02'], $this->ids($plan->dependents($plan->ticket('L0-03'))));
    }

    public function test_cross_links_go_both_ways_between_software_and_language(): void
    {
        $links = array_map(
            fn (array $link) => $this->ids([$link['waiting']])[0].' ← '.$this->ids([$link['prerequisite']])[0],
            $this->plan()->crossLinks(),
        );

        $this->assertSame(['G-02 ← L0-03', 'lot 1.1 ← G-02'], $links);
    }

    public function test_pending_decisions_list_the_unfinished_work_waiting_for_them(): void
    {
        $pending = $this->plan()->pendingDecisions();

        $this->assertCount(1, $pending);
        $this->assertSame('D-03', $pending[0]['decision']->id);
        $this->assertSame(['L0-03'], $this->ids($pending[0]['waiting']));
    }

    public function test_unknown_references_are_reported(): void
    {
        $lot = (new PlanParser)->parseLot("# Lot 9 — Test\n\n### L9-01 · x  `S`\n- [ ] **But** : x\n- **Dépend de** : L9-99, lot 7 · D-42", 'lots/lot-9.md');
        $plan = new Plan([$lot], (new PlanParser)->parseDecisions(self::DECISIONS));

        $this->assertSame([
            ['source' => 'L9-01', 'reference' => 'L9-99'],
            ['source' => 'L9-01', 'reference' => 'lot 7'],
            ['source' => 'L9-01', 'reference' => 'D-42'],
        ], $plan->unknownReferences());
    }

    public function test_remaining_days_count_half_a_day_for_s_and_one_for_m(): void
    {
        $plan = $this->plan();

        $this->assertSame(1.5, $plan->remainingDays($plan->lot('0')));
    }

    private function plan(?string $inProgressId = null): Plan
    {
        $parser = new PlanParser;

        return new Plan(
            [
                $parser->parseLot(self::ECRIRE, 'lots/lot-2.md'),
                $parser->parseLot(self::FLOCON, 'lots/lot-1-1.md'),
                $parser->parseLot(self::LANGAGE, 'lots/lot-g.md'),
                $parser->parseLot(self::SOCLE, 'lots/lot-0.md'),
            ],
            $parser->parseDecisions(self::DECISIONS),
            $inProgressId,
        );
    }

    /**
     * @param  list<Ticket|Lot>  $items
     * @return list<string>
     */
    private function ids(array $items): array
    {
        return array_map(fn (Ticket|Lot $item) => $item instanceof Lot ? 'lot '.$item->id : $item->id, $items);
    }
}
