<?php

declare(strict_types=1);

namespace Givre\Ast;

/** Un nom utilisé comme valeur, par exemple une option de `choice`. */
final readonly class IdentifierValue implements Value
{
    public const DESCRIPTION = 'un nom';

    public function __construct(
        public string $name,
    ) {}

    public function describe(): string
    {
        return self::DESCRIPTION;
    }

    public function toSource(): string
    {
        return $this->name;
    }
}
