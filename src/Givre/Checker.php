<?php

declare(strict_types=1);

namespace Givre;

use Givre\Ast\Declaration;
use Givre\Ast\IdentifierValue;
use Givre\Ast\IntegerValue;
use Givre\Ast\Program;
use Givre\Ast\RangeValue;
use Givre\Ast\TypeRef;

/**
 * Vérificateur : contrôle le sens d'un programme syntaxiquement correct.
 * Contrairement au Parser, il signale toutes les erreurs d'un coup.
 */
final class Checker
{
    /**
     * Types de champs connus et, pour chacun, ses arguments nommés et les genres de valeur acceptés.
     * `choice` est à part : ses arguments sont des options sans nom.
     * Un type ajouté ici doit l'être aussi dans tools/vscode-givre/syntaxes/givre.tmLanguage.json (motif `field-type`).
     */
    public const TYPES = [
        'line' => ['max' => [IntegerValue::class]],
        'text' => ['lines' => [IntegerValue::class, RangeValue::class]],
        'number' => ['min' => [IntegerValue::class], 'max' => [IntegerValue::class]],
        'choice' => [],
    ];

    private const CHOICE = 'choice';

    private const RESERVED_FIELD_NAMES = ['id', 'created_at', 'updated_at'];

    /** @var list<Diagnostic> */
    private array $diagnostics = [];

    /**
     * @return list<Diagnostic> Triés par position dans le fichier.
     */
    public function check(Program $program): array
    {
        $this->diagnostics = [];

        $declarations = $this->indexDeclarations($program);

        foreach ($program->declarations as $declaration) {
            $this->checkMembers($declaration);
            $this->checkDevelops($declaration, $declarations);
        }

        $this->checkCycles($declarations);

        usort(
            $this->diagnostics,
            fn (Diagnostic $a, Diagnostic $b): int => [$a->span->line, $a->span->column] <=> [$b->span->line, $b->span->column],
        );

        return $this->diagnostics;
    }

    /**
     * G001. Indexe les déclarations par nom (sans casse), en gardant la première.
     *
     * @return array<string, Declaration> Dans l'ordre du fichier.
     */
    private function indexDeclarations(Program $program): array
    {
        $index = [];

        foreach ($program->declarations as $declaration) {
            $key = $declaration->name->key();

            if (isset($index[$key])) {
                $this->report('G001', sprintf(
                    '« %s » est déjà déclaré ligne %d.',
                    $declaration->name->name,
                    $index[$key]->span->line,
                ), $declaration->name->span);

                continue;
            }

            $index[$key] = $declaration;
        }

        return $index;
    }

    /** G002, G003, G004, G011, G012, puis les types. */
    private function checkMembers(Declaration $declaration): void
    {
        foreach (array_slice($declaration->instructions, 1) as $instruction) {
            $this->report('G003', sprintf(
                '« %s » a déjà une consigne (ligne %d) : une seule consigne par déclaration.',
                $declaration->name->name,
                $declaration->instructions[0]->span->line,
            ), $instruction->span);
        }

        if ($declaration->isIteration() && $declaration->fields === []) {
            $this->report('G004', sprintf(
                "L'itération « %s » n'a aucun champ : il n'y a rien à saisir.",
                $declaration->name->name,
            ), $declaration->name->span);
        }

        $seen = [];

        foreach ($declaration->fields as $field) {
            $key = $field->name->key();

            if (in_array($key, self::RESERVED_FIELD_NAMES, true)) {
                $this->report('G011', sprintf(
                    'Le nom « %s » est réservé : choisissez-en un autre.',
                    $field->name->name,
                ), $field->name->span);
            } elseif (isset($seen[$key])) {
                $this->report('G002', sprintf(
                    'Le champ « %s » existe déjà dans « %s » (ligne %d).',
                    $field->name->name,
                    $declaration->name->name,
                    $seen[$key],
                ), $field->name->span);
            } else {
                $seen[$key] = $field->name->span->line;
            }

            foreach (array_slice($field->required, 1) as $span) {
                $this->report('G012', sprintf(
                    '« required » est écrit plusieurs fois pour le champ « %s ».',
                    $field->name->name,
                ), $span);
            }

            $this->checkType($field->type);
        }
    }

    /** G007, G008, G009, puis G010 pour `choice`. */
    private function checkType(TypeRef $type): void
    {
        $typeName = $type->name->name;

        if (! array_key_exists($typeName, self::TYPES)) {
            $this->report('G007', sprintf(
                'Type inconnu « %s ». Types possibles : %s.%s',
                $typeName,
                implode(', ', array_keys(self::TYPES)),
                $this->suggest($typeName, array_keys(self::TYPES)),
            ), $type->name->span);

            return;
        }

        if ($typeName === self::CHOICE) {
            $this->checkChoice($type);

            return;
        }

        $allowed = self::TYPES[$typeName];
        $seen = [];

        foreach ($type->arguments as $argument) {
            if ($argument->labelSpan !== null) {
                $this->report('G008', sprintf(
                    'Seules les options de « choice » ont un libellé : « %s » n\'en accepte pas ici.',
                    $typeName,
                ), $argument->labelSpan);

                continue;
            }

            if ($argument->name === null) {
                $this->report('G008', sprintf(
                    'Le type « %s » attend des arguments nommés, par exemple « %s: … ».',
                    $typeName,
                    array_key_first($allowed),
                ), $argument->span);

                continue;
            }

            $argumentName = $argument->name->name;

            if (! array_key_exists($argumentName, $allowed)) {
                $this->report('G008', sprintf(
                    "Le type « %s » n'accepte pas l'argument « %s ». Arguments possibles : %s.",
                    $typeName,
                    $argumentName,
                    implode(', ', array_keys($allowed)),
                ), $argument->span);

                continue;
            }

            if (isset($seen[$argumentName])) {
                $this->report('G008', sprintf("L'argument « %s » est donné deux fois.", $argumentName), $argument->span);

                continue;
            }

            $seen[$argumentName] = true;

            if (! in_array($argument->value::class, $allowed[$argumentName], true)) {
                $this->report('G008', sprintf(
                    "L'argument « %s » attend %s, pas %s.",
                    $argumentName,
                    implode(' ou ', array_map(fn (string $class): string => $class::DESCRIPTION, $allowed[$argumentName])),
                    $argument->value->describe(),
                ), $argument->span);

                continue;
            }

            $value = $argument->value;
            if ($value instanceof RangeValue && ($value->min < 1 || $value->min > $value->max)) {
                $this->report('G009', sprintf(
                    'Intervalle « %s » invalide : il faut 1 ≤ début ≤ fin.',
                    $value->toSource(),
                ), $argument->span);
            }
        }
    }

    /** G008, G010. */
    private function checkChoice(TypeRef $type): void
    {
        $options = [];

        foreach ($type->arguments as $argument) {
            if ($argument->name !== null) {
                $this->report('G008', "Les options de « choice » s'écrivent sans nom d'argument, par exemple « choice(main \"Principal\", secondary \"Secondaire\") ».", $argument->span);

                continue;
            }

            if (! $argument->value instanceof IdentifierValue) {
                $this->report('G008', sprintf(
                    'Une option de « choice » est un nom, pas %s.',
                    $argument->value->describe(),
                ), $argument->span);

                continue;
            }

            $key = strtolower($argument->value->name);

            if (isset($options[$key])) {
                $this->report('G010', sprintf("L'option « %s » apparaît deux fois.", $argument->value->name), $argument->span);

                continue;
            }

            $options[$key] = true;
        }

        if (count($type->arguments) < 2) {
            $this->report('G010', 'Le type « choice » demande au moins deux options, par exemple « choice(main "Principal", secondary "Secondaire") ».', $type->name->span);
        }
    }

    /**
     * G005.
     *
     * @param  array<string, Declaration>  $declarations
     */
    private function checkDevelops(Declaration $declaration, array $declarations): void
    {
        $develops = $declaration->develops;

        if ($develops === null) {
            return;
        }

        if ($develops->key() === $declaration->name->key()) {
            $this->report('G005', 'Une itération ne peut pas se développer elle-même.', $develops->span);

            return;
        }

        $target = $declarations[$develops->key()] ?? null;

        if ($target === null) {
            $iterationNames = array_map(
                fn (Declaration $candidate): string => $candidate->name->name,
                array_filter($declarations, fn (Declaration $candidate): bool => $candidate->isIteration()),
            );

            $this->report('G005', sprintf(
                'Aucune itération ne s\'appelle « %s ».%s',
                $develops->name,
                $this->suggest($develops->name, $iterationNames),
            ), $develops->span);

            return;
        }

        if (! $target->isIteration()) {
            $this->report('G005', sprintf(
                '« %s » est une fiche : seule une itération peut être développée.',
                $target->name->name,
            ), $develops->span);
        }
    }

    /**
     * G006. Chaque itération en développe au plus une : on suit la chaîne depuis chacune.
     *
     * @param  array<string, Declaration>  $declarations
     */
    private function checkCycles(array $declarations): void
    {
        /** @var array<string, string> $edges itération => itération qu'elle développe */
        $edges = [];

        foreach ($declarations as $key => $declaration) {
            $target = $declaration->develops?->key();

            if ($target !== null && $target !== $key && ($declarations[$target] ?? null)?->isIteration() === true) {
                $edges[$key] = $target;
            }
        }

        $order = array_flip(array_keys($declarations));
        $reported = [];

        foreach (array_keys($edges) as $start) {
            $path = [];
            $current = $start;

            while (isset($edges[$current]) && ! in_array($current, $path, true)) {
                $path[] = $current;
                $current = $edges[$current];
            }

            if (! in_array($current, $path, true)) {
                continue; // la chaîne s'arrête sur une itération qui n'en développe aucune
            }

            $cycle = array_slice($path, (int) array_search($current, $path, true));

            // On présente le cycle à partir de l'itération déclarée en premier.
            $positions = array_map(fn (string $key): int => $order[$key], $cycle);
            $first = (int) array_search(min($positions), $positions, true);
            $cycle = [...array_slice($cycle, $first), ...array_slice($cycle, 0, $first)];

            $id = implode('>', $cycle);
            if (isset($reported[$id])) {
                continue;
            }
            $reported[$id] = true;

            $names = array_map(fn (string $key): string => $declarations[$key]->name->name, $cycle);
            $names[] = $names[0];

            /** @var Declaration $head */
            $head = $declarations[$cycle[0]];

            $this->report('G006', sprintf(
                'Les itérations se développent en boucle : %s.',
                implode(' → ', $names),
            ), $head->develops->span);
        }
    }

    /**
     * @param  iterable<string>  $candidates
     */
    private function suggest(string $word, iterable $candidates): string
    {
        $best = null;
        $bestDistance = 3; // au plus 2 fautes

        foreach ($candidates as $candidate) {
            $distance = levenshtein(strtolower($word), strtolower($candidate));

            if ($distance < $bestDistance && $distance < strlen($word)) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        return $best === null ? '' : sprintf(' Vouliez-vous dire « %s » ?', $best);
    }

    private function report(string $code, string $message, Span $span): void
    {
        $this->diagnostics[] = new Diagnostic($code, $message, $span);
    }
}
