<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('crirms:backup --type=DATABASE')->dailyAt('02:00');
