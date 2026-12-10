<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Givre\Analyzer;
use Givre\DiagnosticFormatter;
use Givre\TreePrinter;
use Illuminate\Console\Command;

class GivreCheckCommand extends Command
{
    protected $signature = 'givre:check
        {fichier=givre/helperbook.givre : Fichier Givre à vérifier, relatif à la racine du projet}
        {--arbre : Affiche l\'arbre syntaxique, réécrit en Givre}';

    protected $description = 'Analyse et vérifie un fichier Givre';

    public function handle(Analyzer $analyzer, TreePrinter $printer): int
    {
        $file = (string) $this->argument('fichier');
        $path = str_starts_with($file, '/') ? $file : base_path($file);

        if (! is_file($path)) {
            $this->error("Fichier introuvable : {$file}");

            return self::FAILURE;
        }

        $source = (string) file_get_contents($path);
        $analysis = $analyzer->analyze($source);

        foreach ($analysis->diagnostics as $diagnostic) {
            $this->line(DiagnosticFormatter::format($diagnostic, $source, $file));
            $this->newLine();
        }

        if (! $analysis->isValid()) {
            $count = count($analysis->diagnostics);
            $this->error(sprintf('%d erreur%s.', $count, $count > 1 ? 's' : ''));

            return self::FAILURE;
        }

        $program = $analysis->program;

        if ($this->option('arbre')) {
            $this->line($printer->print($program));
        }

        $fieldCount = array_sum(array_map(fn ($declaration) => count($declaration->fields), $program->declarations));

        $this->info(sprintf(
            '%s : OK · %d itération(s), %d fiche(s), %d champ(s).',
            $file,
            count($program->iterations()),
            count($program->sheets()),
            $fieldCount,
        ));

        return self::SUCCESS;
    }
}
