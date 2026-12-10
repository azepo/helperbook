<?php

declare(strict_types=1);

namespace Givre\Ast;

final readonly class IntegerValue implements Value
{
    public const DESCRIPTION = 'un entier';

    public function __construct(
        public int $value,
    ) {}

    public function describe(): string
    {
        return self::DESCRIPTION;
    }

    public function toSource(): string
    {
        return (string) $this->value;
    }
}
