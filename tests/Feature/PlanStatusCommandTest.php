<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

final class PlanStatusCommandTest extends TestCase
{
    private string $docs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->docs = sys_get_temp_dir().'/plan-status-'.uniqid();
        File::ensureDirectoryExists($this->docs.'/lots');

        File::put($this->docs.'/lots/lot-0.md', <<<'MD'
            # Lot 0 — Socle

            **Jalon** : M0 — ça tourne.

            ### L0-01 · Spike  `M`
            - [x] **But** : savoir.
            - **Dépend de** : —

            ### L0-02 · Outillage  `S`
            - [ ] **But** : la pile front.
            - **Dépend de** : L0-01

            ### L0-03 · Fichier projet  `M`
            - [ ] **But** : un roman = un fichier.
            - **Accepté si** : deux romans ne se mélangent pas.
            - **Dépend de** : L0-02 · **Décision** : [D-03](../decisions.md)
            MD);

        File::put($this->docs.'/lots/lot-g.md', <<<'MD'
            # Lot G — Langage Givre

            ### G-01 · Générateur  `M`
            - [ ] **But** : générer.
            - **Dépend de** : L0-03
            MD);

        File::put($this->docs.'/decisions.md', <<<'MD'
            ## Décisions à trancher

            ### D-03 · Format projet — *proposé : oui*
            MD);

        Process::fake(['*' => Process::result(output: "main\n")]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docs);

        parent::tearDown();
    }

    public function test_the_summary_shows_lots_ready_tickets_cross_links_and_pending_decisions(): void
    {
        $this->artisan('plan:status', ['--docs' => $this->docs])
            ->expectsOutputToContain('1/4 tickets faits')
            ->expectsOutputToContain('Langage Givre [Givre]')
            ->expectsOutputToContain('○ faisable L0-02')
            ->expectsOutputToContain('Givre attend le logiciel')
            ->expectsOutputToContain('D-03 Format projet → L0-03')
            ->assertSuccessful();
    }

    public function test_the_ticket_of_the_current_branch_is_in_progress(): void
    {
        Process::fake(['*' => Process::result(output: "feat/L0-02-outillage\n")]);

        $this->artisan('plan:status', ['--docs' => $this->docs])
            ->expectsOutputToContain('▶ en cours L0-02')
            ->assertSuccessful();
    }

    public function test_a_lot_shows_each_ticket_with_what_it_still_waits_for(): void
    {
        $this->artisan('plan:status', ['cible' => 'g', '--docs' => $this->docs])
            ->expectsOutputToContain('Lot G — Langage Givre')
            ->expectsOutputToContain('| L0-03')
            ->expectsOutputToContain('0/1 faits')
            ->assertSuccessful();
    }

    public function test_a_ticket_shows_its_goal_prerequisites_dependents_and_decisions(): void
    {
        $this->artisan('plan:status', ['cible' => 'L0-03', '--docs' => $this->docs])
            ->expectsOutputToContain('deux romans ne se mélangent pas')
            ->expectsOutputToContain('L0-02 Outillage')
            ->expectsOutputToContain('G-01')
            ->expectsOutputToContain('D-03 Format projet (à trancher)')
            ->assertSuccessful();
    }

    public function test_the_mermaid_graph_is_written_as_markdown_with_its_legend(): void
    {
        $this->artisan('plan:status', ['--mermaid' => true, '--docs' => $this->docs])
            ->expectsOutputToContain('## Dépendances · lots 0 et G')
            ->expectsOutputToContain('| contour **épais**, fond blanc, « ○ FAISABLE »')
            ->expectsOutputToContain('L0_03 ==> G_01')
            ->assertSuccessful();
    }

    public function test_the_mermaid_graph_accepts_several_lots_and_can_hide_done_tickets(): void
    {
        $this->artisan('plan:status', ['cible' => ['G', '0'], '--mermaid' => true, '--reste' => true, '--docs' => $this->docs])
            ->expectsOutputToContain('## Dépendances · lots G et 0 (reste à faire)')
            ->doesntExpectOutputToContain('L0_01[')
            ->assertSuccessful();
    }

    public function test_several_targets_need_the_mermaid_option(): void
    {
        $this->artisan('plan:status', ['cible' => ['0', 'G'], '--docs' => $this->docs])->assertFailed();
    }

    public function test_an_unknown_target_fails(): void
    {
        $this->artisan('plan:status', ['cible' => 'L9-99', '--docs' => $this->docs])->assertFailed();
    }

    public function test_a_missing_docs_folder_fails(): void
    {
        $this->artisan('plan:status', ['--docs' => $this->docs.'/absent'])->assertFailed();
    }

    public function test_the_project_plan_has_no_unknown_reference(): void
    {
        $this->artisan('plan:status')
            ->expectsOutputToContain('Liens entre le logiciel et Givre')
            ->doesntExpectOutputToContain('Références inconnues')
            ->assertSuccessful();
    }
}
