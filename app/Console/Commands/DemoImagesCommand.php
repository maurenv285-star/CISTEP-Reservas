<?php

namespace App\Console\Commands;

use App\Support\DemoImages;
use Illuminate\Console\Command;

class DemoImagesCommand extends Command
{
    protected $signature = 'cistep:demo-images {--force : Reemplaza las fotos de los recursos de demostración}';

    protected $description = 'Adjunta las imágenes ilustrativas locales a los recursos de demostración (sin Internet).';

    public function handle(): int
    {
        $n = DemoImages::attach((bool) $this->option('force'));
        $f = DemoImages::fillFeatures();
        $this->info("Imágenes adjuntadas a {$n} recurso(s); características completadas en {$f}.");

        return self::SUCCESS;
    }
}
