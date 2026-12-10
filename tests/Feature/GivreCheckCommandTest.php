<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class GivreCheckCommandTest extends TestCase
{
    public function test_the_helperbook_description_passes(): void
    {
        $this->artisan('givre:check')
            ->expectsOutputToContain('OK · 2 itération(s), 2 fiche(s), 12 champ(s).')
            ->assertSuccessful();
    }

    public function test_errors_are_listed_and_the_command_fails(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'givre');
        file_put_contents($path, 'fiche L { champ a : textee }');

        try {
            $this->artisan('givre:check', ['fichier' => $path])
                ->expectsOutputToContain('G007 · Type inconnu « textee »')
                ->expectsOutputToContain('1 erreur.')
                ->assertFailed();
        } finally {
            unlink($path);
        }
    }

    public function test_a_missing_file_fails(): void
    {
        $this->artisan('givre:check', ['fichier' => 'givre/absent.givre'])->assertFailed();
    }
}
