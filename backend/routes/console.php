<?php

use Illuminate\Support\Facades\Schedule;

// Keep today's estimate fresh as appliances change during the day.
Schedule::command('consumption:recompute')->hourly();

// Detect high consumption / unusual spikes daily.
Schedule::command('alerts:evaluate')->dailyAt('23:30');

// Refresh personalized recommendations weekly.
Schedule::command('recommendations:generate')->weeklyOn(1, '08:00');
