<?php

namespace App\Services;

use App\Support\UserAgentInfo;
use Jenssegers\Agent\Agent;

class Ua
{
    public function parse(string $userAgent): UserAgentInfo
    {
        $agent = new Agent;
        $agent->setUserAgent($userAgent);

        return new UserAgentInfo(
            device: match (true) {
                $agent->isTablet() => 'tablet',
                $agent->isMobile() => 'mobile',
                default => 'desktop',
            },
            browser: $agent->browser() ?: null,
            os: $agent->platform() ?: null,
        );
    }
}
