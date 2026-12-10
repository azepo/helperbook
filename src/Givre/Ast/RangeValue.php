<?php

declare(strict_types=1);

namespace Givre\Ast;

/** Intervalle d'entiers : `3..6`. */
final readonly class RangeValue implements Value
{
    public const DESCRIPTION = 'un intervalle';

    public function __construct(
        public int $min,
        public int $max,
    ) {}

    public function describe(): string
    {
        return self::DESCRIPTION;
    }

    public function toSource(): string
    {
        return sprintf('%d..%d', $this->min, $this->max);
    }
}
