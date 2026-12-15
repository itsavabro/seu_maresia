<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('maresia:close-day --auto --include-open')
    ->dailyAt('06:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping();
