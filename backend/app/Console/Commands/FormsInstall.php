<?php

namespace App\Console\Commands;

use App\Support\FormDefaults;
use Illuminate\Console\Command;

class FormsInstall extends Command
{
    protected $signature = 'forms:install';

    protected $description = 'Create the Contact, Landowners and Clients forms if they do not exist yet (safe to re-run)';

    public function handle(): int
    {
        $this->info(FormDefaults::install().' forms created');

        return self::SUCCESS;
    }
}
