<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ProjectInitialize extends Command
{

    protected $signature = 'project:init';

    protected $description = 'Project Initialization';

    public function handle()
    {
        $this->call('migrate:fresh', [
            '--force' => true,
        ]);
        $this->call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
        ]);
        $this->call('db:seed', [
            '--force' => true,
        ]);

        $this->call('filament:optimize-clear');
        $this->call('optimize:clear');
    }
}
