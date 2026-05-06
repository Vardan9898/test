<?php

namespace App\Services;

use Jenssegers\Agent\Agent;

class Ua
{
    /**
     * @return array{device: string, browser: ?string, os: ?string}
     */
    public function parse(string $userAgent): array
    {
        $agent = new Agent;
        $agent->setUserAgent($userAgent);

        return [
            'device' => match (true) {
                $agent->isTablet() => 'tablet',
                $agent->isMobile() => 'mobile',
                default => 'desktop',
            },
            'browser' => $agent->browser() ?: null,
            'os' => $agent->platform() ?: null,
        ];
    }
}
