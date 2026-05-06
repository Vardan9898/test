<?php

namespace App\Support;

final readonly class UserAgentInfo
{
    public function __construct(
        public string $device,
        public ?string $browser,
        public ?string $os,
    ) {}
}
