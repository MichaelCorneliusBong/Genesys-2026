<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class Recache extends Command
{

    protected $signature = 'project:cache';

    protected $description = 'Project Cache Refresh';

    public function handle()
    {
        $this->call('filament:optimize-clear');
        $this->call('optimize:clear');
        $this->call('optimize');
        $this->call('filament:optimize');
    }
}
