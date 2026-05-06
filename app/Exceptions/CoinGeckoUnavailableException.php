<?php

namespace App\Exceptions;

use RuntimeException;

class CoinGeckoUnavailableException extends RuntimeException
{
    public static function status(int $status): self
    {
        return new self("CoinGecko returned HTTP {$status}");
    }

    public static function malformed(): self
    {
        return new self('CoinGecko response is not a JSON array');
    }
}
