<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('crypto:fetch')
    ->everyFiveMinutes()
    ->withoutOverlapping();
