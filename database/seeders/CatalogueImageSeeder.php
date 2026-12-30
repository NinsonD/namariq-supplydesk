<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;

class CatalogueImageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Catalogue sample images can only be seeded locally or in tests.');
        }

        $disk = Storage::disk('local');

        foreach (File::glob(resource_path('images/catalogue/*.webp')) as $source) {
            $code = strtoupper(pathinfo($source, PATHINFO_FILENAME));
            $material = Material::query()->where('code', $code)->whereNull('image_path');
            if (! $material->exists()) {
                continue;
            }

            $destination = 'materials/catalogue-thumbnails/'.basename($source);
            if (! $disk->put($destination, File::get($source))) {
                throw new RuntimeException("Could not store the catalogue image for {$code}.");
            }

            $material->update(['image_path' => $destination]);
        }
    }
}
