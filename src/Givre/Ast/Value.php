<?php

declare(strict_types=1);

namespace Givre\Ast;

/**
 * Valeur littérale d'un argument.
 * Chaque implémentation définit la constante DESCRIPTION (« un entier »…), utilisée dans les messages.
 */
interface Value
{
    /** Genre de la valeur, avec article : « un entier », « un intervalle »… */
    public function describe(): string;

    /** La valeur réécrite en Givre. */
    public function toSource(): string;
}
