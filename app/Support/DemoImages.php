<?php

namespace App\Support;

use App\Models\Resource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imágenes ilustrativas locales para los recursos de demostración (sin Internet ni enlaces externos).
 * Los archivos viven en database/seeders/demo-images y se copian al disco privado del sistema.
 */
class DemoImages
{
    /** nombre del recurso => archivo ilustrativo */
    public const MAP = [
        'Laboratorio de Computación 1' => 'computacion-1',
        'Laboratorio de Computación 2' => 'computacion-2',
        'Laboratorio de Informática' => 'informatica',
        'Laboratorio de Redes' => 'redes',
        'Laboratorio de Robótica' => 'robotica',
        'Laboratorio de Física' => 'fisica',
        'Laboratorio de Química' => 'quimica',
        'Laboratorio de Electrónica' => 'electronica',
        'Sala Multimedia' => 'sala-multimedia',
        'Auditorio CISTEP' => 'auditorio',
        'Proyector Epson X200' => 'proyector-1',
        'Proyector BenQ MX560' => 'proyector-2',
        'Laptop Institucional Lenovo' => 'laptop',
        'Kit de Robótica Arduino' => 'kit-robotica',
        'Impresora 3D' => 'impresora-3d',
    ];

    public const FEATURES = [
        'Laboratorio de Computación 1' => "30 computadoras\nProyector\nAire acondicionado",
        'Laboratorio de Computación 2' => "30 computadoras\nPizarra acrílica\nRed cableada",
        'Laboratorio de Informática' => "Equipos de escritorio\nSoftware de desarrollo\nProyector",
        'Laboratorio de Redes' => "Switches y routers\nCableado estructurado\nBancos de trabajo",
        'Laboratorio de Robótica' => "Kits de robótica\nBrazos didácticos\nHerramientas de montaje",
        'Laboratorio de Física' => "Equipos de mecánica y ondas\nInstrumentos de medición",
        'Laboratorio de Química' => "Material de vidrio\nCampana de extracción\nMesones con tomas de agua",
        'Laboratorio de Electrónica' => "Fuentes y osciloscopios\nProtoboards y componentes\nEstaciones de soldadura",
        'Sala Multimedia' => "Proyector y pantalla\nSistema de sonido\nSillas móviles",
        'Auditorio CISTEP' => "Escenario y podio\nSistema de sonido\nButacas fijas",
        'Proyector Epson X200' => "Proyección HDMI\nControl remoto\nCable y adaptadores",
        'Proyector BenQ MX560' => "Proyección HDMI\nControl remoto\nCable y adaptadores",
        'Laptop Institucional Lenovo' => "Equipo portátil\nCargador incluido\nSoftware ofimático",
        'Kit de Robótica Arduino' => "Placa programable\nSensores y actuadores\nProtoboard y cables",
        'Impresora 3D' => "Impresión por capas (PLA)\nRequiere supervisión del técnico",
    ];

    /**
     * Adjunta la imagen ilustrativa a los recursos que aún no tienen fotografías.
     * Con $force reemplaza las imágenes del recurso. Devuelve cuántos recursos se actualizaron.
     */
    public static function attach(bool $force = false): int
    {
        $dir = database_path('seeders/demo-images');
        $done = 0;

        foreach (self::MAP as $name => $slug) {
            $file = "$dir/$slug.jpg";
            $resource = Resource::where('name', $name)->first();

            if (! $resource || ! File::exists($file)) {
                continue;
            }
            if ($resource->images()->exists() && ! $force) {
                continue;
            }
            if ($force) {
                foreach ($resource->images as $old) {
                    Storage::disk('local')->delete($old->path);
                    $old->delete();
                }
            }

            $path = 'resource-images/' . $resource->id . '/' . Str::uuid() . '.jpg';
            Storage::disk('local')->put($path, File::get($file));
            $resource->images()->create([
                'path' => $path,
                'original_name' => $slug . '.jpg',
                'mime' => 'image/jpeg',
                'size' => File::size($file),
                'is_cover' => true,
                'sort' => 0,
            ]);
            $done++;
        }

        return $done;
    }

    /** Completa las características de los recursos de demostración que no tienen. */
    public static function fillFeatures(): int
    {
        $n = 0;
        foreach (self::FEATURES as $name => $text) {
            $n += Resource::where('name', $name)->where(fn ($q) => $q->whereNull('features')->orWhere('features', ''))->update(['features' => $text]);
        }

        return $n;
    }
}
