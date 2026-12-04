<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportCodebase extends Command
{
    protected $signature = 'app:export-codebase {--output=codebase.txt : De bestandsnaam voor de export}';

    protected $description = 'Bundelt alle relevante applicatiecode naar één tekstbestand voor code-review';

    public function handle(): int
    {
        $outputPath = base_path((string) $this->option('output'));
        $directories = ['app', 'routes', 'database', 'resources/views', 'tests'];
        $singleFiles = ['composer.json', 'package.json'];

        $content = [];

        foreach ($directories as $dir) {
            $fullDir = base_path($dir);
            if (!File::isDirectory($fullDir)) {
                continue;
            }

            foreach (File::allFiles($fullDir) as $file) {
                // Sla binaire SQLite-bestanden over
                if (str_contains($file->getFilename(), '.sqlite')) {
                    continue;
                }

                $relativePath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $file->getPathname());
                $content[] = "=== FILE: {$relativePath} ===";
                $content[] = $file->getContents();
                $content[] = '';
            }
        }

        foreach ($singleFiles as $file) {
            $fullFile = base_path($file);
            if (File::exists($fullFile)) {
                $content[] = "=== FILE: {$file} ===";
                $content[] = File::get($fullFile);
                $content[] = '';
            }
        }

        File::put($outputPath, implode(PHP_EOL, $content));

        $this->info("Codebase succesvol geëxporteerd naar: {$this->option('output')}");

        return self::SUCCESS;
    }
}
