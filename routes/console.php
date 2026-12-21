<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('simawas:jalankan-jadwal')->everyMinute()->withoutOverlapping();
