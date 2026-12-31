<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ebb:send-reminders')->hourly();
Schedule::command('model:prune')->daily();
