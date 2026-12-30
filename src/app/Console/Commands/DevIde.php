<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DevIde extends Command
{

    protected $signature = 'dev:init';

    protected $description = 'Generate IDE Helpers.';

    public function handle()
    {
        $this->call('ide-helper:generate');
        $this->call('ide-helper:models', [
            '--nowrite' => true,
            '--write-eloquent-helper' => true,
            '--reset' => true,
        ]);
        $this->call('ide-helper:meta');

    }
}
