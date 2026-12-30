<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ProjectUpdate extends Command
{

    protected $signature = 'project:update';

    protected $description = 'Project Update';

    public function handle()
    {
        $this->call('migrate');
        $this->call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
        ]);
        $this->call('filament:optimize-clear');
        $this->call('optimize:clear');
    }
}
