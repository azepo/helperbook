<?php

declare(strict_types=1);

namespace Givre;

use Givre\Ast\Program;
use Givre\Ast\StringValue;

/**
 * Réécrit un arbre syntaxique en Givre, sous une forme normalisée.
 * Sert à afficher l'arbre (`givre:check --arbre`) et à tester l'analyseur :
 * réanalyser la sortie doit redonner exactement la même sortie.
 */
final class TreePrinter
{
    public function print(Program $program): string
    {
        $blocks = [];

        foreach ($program->declarations as $declaration) {
            $head = $declaration->kind->keyword().' '.$declaration->name->name;

            if ($declaration->label !== null) {
                $head .= ' '.StringValue::quote($declaration->label);
            }

            if ($declaration->develops !== null) {
                $head .= ' develops '.$declaration->develops->name;
            }

            $lines = [$head.' {'];

            foreach ($declaration->instructions as $instruction) {
                $lines[] = '    instruction '.StringValue::quote($instruction->text);
            }

            foreach ($declaration->fields as $field) {
                $lines[] = sprintf(
                    '    field %s%s : %s%s',
                    $field->name->name,
                    $field->label === null ? '' : ' '.StringValue::quote($field->label),
                    $field->type->toSource(),
                    str_repeat(' required', count($field->required)),
                );
            }

            $lines[] = '}';
            $blocks[] = implode("\n", $lines);
        }

        return implode("\n\n", $blocks)."\n";
    }
}
