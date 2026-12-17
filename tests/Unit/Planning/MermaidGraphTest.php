<?php

declare(strict_types=1);

namespace Tests\Unit\Planning;

use App\Planning\MermaidGraph;
use App\Planning\Plan;
use App\Planning\PlanParser;
use PHPUnit\Framework\TestCase;

final class MermaidGraphTest extends TestCase
{
    private const SOCLE = <<<'MD'
        # Lot 0 — Socle

        ### L0-01 · Spike  `M`
        - [x] **But** : savoir.

        ### L0-02 · Outillage  `S`
        - [ ] **But** : outiller.
        - **Dépend de** : L0-01

        ### L0-03 · Projet "fichier"  `M`
        - [ ] **But** : un fichier.
        - **Dépend de** : L0-01, L0-02
        MD;

    private const LANGAGE = <<<'MD'
        # Lot G — Langage Givre

        ### G-01 · Générateur  `M`
        - [ ] **But** : générer.
        - **Dépend de** : L0-03
        MD;

    private const FLOCON = <<<'MD'
        # Lot 1.1 — Assistant Flocon

        **Dépend de** : lot 0, G-01

        ### L1.1-01 · Assistant  `M`
        - [ ] **But** : guider.
        MD;

    public function test_the_state_is_written_in_words_in_every_box(): void
    {
        $graph = $this->render(['0']);

        $this->assertStringContainsString('L0_01["<b>L0-01</b><br/>Spike<br/>✓ FAIT"]:::done', $graph);
        $this->assertStringContainsString('L0_02["<b>L0-02</b><br/>Outillage<br/>○ FAISABLE"]:::ready', $graph);
        $this->assertStringContainsString('<br/>✗ BLOQUÉ"]:::blocked', $graph);
        $this->assertStringContainsString('Projet #quot;fichier#quot;', $graph);
    }

    public function test_the_ticket_of_the_git_branch_is_shown_in_progress(): void
    {
        $this->assertStringContainsString('▶ EN COURS"]:::progress', $this->render(['0'], inProgressId: 'L0-02'));
    }

    public function test_an_arrow_implied_by_other_arrows_is_not_drawn(): void
    {
        $graph = $this->render(['0']);

        $this->assertStringContainsString('L0_01 --> L0_02', $graph);
        $this->assertStringContainsString('L0_02 --> L0_03', $graph);
        $this->assertStringNotContainsString('L0_01 --> L0_03', $graph);
    }

    public function test_givre_tickets_have_their_own_shape_and_cross_links_are_thick(): void
    {
        $graph = $this->render(['0', 'G']);

        $this->assertStringContainsString('G_01[["<b>G-01</b>', $graph);
        $this->assertStringContainsString('L0_03 ==> G_01', $graph);
    }

    public function test_prerequisites_from_other_lots_are_added_with_their_lot(): void
    {
        $graph = $this->render(['1.1']);

        $this->assertStringContainsString('lot_0(["<b>Lot 0</b><br/>Socle<br/>1/3 faits · ✗ PAS TERMINÉ"]):::lot', $graph);
        $this->assertStringContainsString('G_01[["<b>G-01</b> · lot G<br/>', $graph);
        $this->assertStringContainsString('G_01 ==> L1_1_01', $graph);
        $this->assertStringContainsString('lot_0 --> L1_1_01', $graph);
    }

    public function test_done_tickets_can_be_left_out(): void
    {
        $graph = $this->render(['0'], remainingOnly: true);

        $this->assertStringNotContainsString('L0_01', $graph);
        $this->assertStringContainsString('(reste à faire)', $graph);
    }

    /** @param  list<string>  $lotIds */
    private function render(array $lotIds, bool $remainingOnly = false, ?string $inProgressId = null): string
    {
        $parser = new PlanParser;
        $plan = new Plan([
            $parser->parseLot(self::SOCLE, 'lots/lot-0.md'),
            $parser->parseLot(self::LANGAGE, 'lots/lot-g.md'),
            $parser->parseLot(self::FLOCON, 'lots/lot-1-1.md'),
        ], [], $inProgressId);

        return (new MermaidGraph($plan))->render(array_map(fn (string $id) => $plan->lot($id), $lotIds), $remainingOnly);
    }
}
