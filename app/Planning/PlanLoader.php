<?php

declare(strict_types=1);

namespace App\Planning;

/** Construit le plan à partir d'un dossier de documentation (`lots/*.md` et `decisions.md`). */
final class PlanLoader
{
    public function __construct(private readonly PlanParser $parser = new PlanParser) {}

    public function load(string $docsPath, ?string $inProgressId = null): Plan
    {
        $lots = [];
        foreach (glob($docsPath.'/lots/*.md') ?: [] as $path) {
            $lot = $this->parser->parseLot((string) file_get_contents($path), 'lots/'.basename($path));
            if ($lot !== null) {
                $lots[] = $lot;
            }
        }

        $decisionsPath = $docsPath.'/decisions.md';
        $decisions = is_file($decisionsPath)
            ? $this->parser->parseDecisions((string) file_get_contents($decisionsPath))
            : [];

        return new Plan($lots, $decisions, $inProgressId);
    }
}
