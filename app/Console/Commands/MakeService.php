<?php

namespace App\Console\Commands;

use File;
use Illuminate\Console\Command;

class MakeService extends Command
{
    protected $signature = 'make:service {name}';
    protected $description = 'Create a new service class';

    public function handle()
    {
        $name = $this->argument('name');
        $path = app_path("Services/{$name}.php");

        if (!File::exists(app_path('Services'))) {
            File::makeDirectory(app_path('Services'));
        }

        if (File::exists($path)) {
            $this->error('Service already exists!');
            return;
        }

        File::put($path, "<?php\n\nnamespace App\Services;\n\nclass {$name}\n{\n}\n");

        $this->info("Service {$name} created successfully.");
    }
}
