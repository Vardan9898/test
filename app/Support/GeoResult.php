<?php

namespace App\Support;

final readonly class GeoResult
{
    public function __construct(
        public ?string $city,
        public ?string $country,
    ) {}

    public static function unknown(): self
    {
        return new self(null, null);
    }
}
