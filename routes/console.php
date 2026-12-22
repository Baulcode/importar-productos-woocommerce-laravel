<?php

use Illuminate\Support\Facades\Schedule;

// Sincronización incremental cada hora (requiere el cron de schedule:run).
Schedule::command('woocommerce:import-products')->hourly()->withoutOverlapping();
