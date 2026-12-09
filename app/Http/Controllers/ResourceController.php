<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LaboratoryType;
use App\Models\Resource;
use App\Models\ResourceImage;
use App\Models\User;
use App\Support\Cistep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResourceController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $assignedOnly = $user->role === 'tecnico' && $request->boolean('asignados');
        $withoutTechnician = $user->role === 'admin' && $request->boolean('sin_tecnico');

        $resources = Resource::with(['laboratoryType', 'technicians', 'images'])
            ->when($assignedOnly, fn ($query) => $query->whereIn('id', $user->assignedResourceIds()))
            ->when($withoutTechnician, fn ($query) => $query->doesntHave('technicians'))
            ->when($request->filled('tipo'), fn ($q) => $q->where('type', $request->tipo))
            ->when($request->filled('estado'), fn ($q) => $q->where('status', $request->estado))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->orderBy('name')->get();
        $laboratoryTypes = LaboratoryType::orderBy('name')->get();

        // Solo el técnico registra y edita recursos (el administrador y los demás roles solo consultan).
        $canManage = $user->role === 'tecnico';
        $technicians = $canManage ? User::where('role', 'tecnico')->where('is_active', true)->orderBy('name')->get() : collect();
        $manageableIds = $canManage ? $resources->filter(fn ($r) => $user->canManageResource($r))->pluck('id')->all() : [];

        return view('recursos', compact('resources', 'laboratoryTypes', 'technicians', 'canManage', 'manageableIds', 'assignedOnly', 'withoutTechnician'));
    }

    /** Detalle de un recurso: fotografías, características, tarifa, horario y estado. */
    public function show($id)
    {
        $resource = Resource::with(['laboratoryType', 'technicians', 'images'])->findOrFail($id);

        $blocks = $resource->blocks()->where('block_date', '>=', today()->toDateString())
            ->where('block_date', '<=', today()->addDays(30)->toDateString())
            ->orderBy('block_date')->orderBy('start_time')->get();

        $user = auth()->user();

        return view('recurso-detalle', [
            'resource' => $resource,
            'blocks' => $blocks,
            'canManage' => $user->canManageResource($resource),
        ]);
    }

    /** Solo un técnico asignado (o cualquiera, si el recurso no tiene técnico) gestiona el recurso. */
    private function authorizeManage(Resource $resource): void
    {
        abort_unless(auth()->user()->canManageResource($resource), 403, 'Este recurso no está asignado a ti.');
    }

    private function rules(): array
    {
        return [
            'laboratory_type_id' => 'nullable|exists:laboratory_types,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:laboratorio,sala,equipo',
            'capacity' => 'nullable|integer|min:1',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:disponible,mantenimiento,inactivo',
            'description' => 'nullable|string|max:2000',
            'features' => 'nullable|string|max:1500',
            'hourly_rate' => 'required|numeric|min:0|max:99999',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i|after:opening_time',
            'open_days' => 'required|array|min:1',
            'open_days.*' => 'integer|between:0,6',
            'cover_index' => 'nullable|integer|between:0,7',
            'technician_ids' => 'nullable|array',
            'technician_ids.*' => 'exists:users,id',
            'images' => 'nullable|array|max:' . self::MAX_IMAGES,
            'images.*' => 'file|mimes:jpg,jpeg,png,webp|mimetypes:image/jpeg,image/png,image/webp|max:3072'
                . '|dimensions:min_width=200,min_height=150,max_width=6000,max_height=6000',
        ];
    }

    private const MAX_IMAGES = 8;

    private function messages(): array
    {
        return [
            'images.*.mimes' => 'Las fotografías deben ser JPG, PNG o WEBP.',
            'images.*.mimetypes' => 'Una de las fotografías no es una imagen válida.',
            'images.*.max' => 'Cada fotografía puede pesar como máximo 3 MB.',
            'images.*.dimensions' => 'Las fotografías deben medir al menos 200×150 px y como máximo 6000×6000 px.',
            'images.*.uploaded' => 'No se pudo subir una de las fotografías (revisa su tamaño).',
            'images.max' => 'Se permiten como máximo ' . self::MAX_IMAGES . ' fotografías por recurso.',
        ];
    }

    /** Guarda las fotografías en el disco privado; se sirven por una ruta controlada. */
    private function storeImages(Resource $resource, ?array $files, ?int $coverIndex = null): int
    {
        $saved = 0;
        $room = self::MAX_IMAGES - $resource->images()->count();

        $created = [];
        foreach (array_slice($files ?? [], 0, max(0, $room)) as $file) {
            $name = Str::uuid() . '.' . ($file->guessExtension() ?: 'jpg');
            $path = $file->storeAs('resource-images/' . $resource->id, $name, 'local');

            $created[] = $resource->images()->create([
                'path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'is_cover' => $resource->images()->count() === 0,
                'sort' => $resource->images()->count(),
            ]);
            $saved++;
        }

        // El técnico puede elegir cuál de las fotos recién subidas será la portada.
        if ($coverIndex !== null && isset($created[$coverIndex])) {
            $resource->images()->update(['is_cover' => false]);
            $created[$coverIndex]->update(['is_cover' => true]);
        }

        return $saved;
    }

    private function payload(array $data): array
    {
        $data['open_days'] = implode(',', $data['open_days']);
        unset($data['technician_ids'], $data['images'], $data['cover_index']);

        return $data;
    }

    private function syncTechnicians(Resource $resource, ?array $ids): void
    {
        // Solo usuarios con rol técnico pueden quedar asignados.
        $valid = User::where('role', 'tecnico')->whereIn('id', $ids ?? [])->pluck('id')->all();
        // Quien registra o edita el recurso queda siempre asignado (así no pierde el acceso).
        $valid[] = auth()->id();
        $resource->technicians()->sync(array_unique($valid));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        $resource = Resource::create($this->payload($data));
        $this->syncTechnicians($resource, $data['technician_ids'] ?? []);
        $this->storeImages($resource, $request->file('images'), $request->filled('cover_index') ? (int) $request->input('cover_index') : null);

        ActivityLog::record('recurso.creado', "Registró el recurso {$resource->name}.", $resource);

        return back()->with('success', 'Recurso registrado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $resource = Resource::findOrFail($id);
        $this->authorizeManage($resource);
        $data = $request->validate($this->rules(), $this->messages());

        $oldRate = $resource->hourly_rate;

        $resource->update($this->payload($data));
        $this->syncTechnicians($resource, $data['technician_ids'] ?? []);
        $this->storeImages($resource, $request->file('images'), $request->filled('cover_index') ? (int) $request->input('cover_index') : null);

        $note = (float) $oldRate !== (float) $resource->hourly_rate
            ? " Tarifa: Bs. {$oldRate} → Bs. {$resource->hourly_rate} (las reservas anteriores no se recalculan)."
            : '';
        ActivityLog::record('recurso.actualizado', "Actualizó el recurso {$resource->name}.{$note}", $resource);

        return back()->with('success', 'Recurso actualizado correctamente.');
    }

    public function destroy($id)
    {
        $resource = Resource::findOrFail($id);
        $this->authorizeManage($resource);

        $active = [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA];

        if ($resource->bookings()->whereIn('reservations.status', $active)->exists()) {
            return back()->with('error', 'No se puede eliminar: el recurso tiene reservas activas.');
        }

        if ($resource->bookings()->exists() || $resource->reservations()->exists()) {
            return back()->with('error', 'No se puede eliminar: el recurso tiene historial de reservas. Márcalo como inactivo.');
        }

        $name = $resource->name;
        Storage::disk('local')->deleteDirectory('resource-images/' . $resource->id);
        $resource->delete();

        ActivityLog::record('recurso.eliminado', "Eliminó el recurso {$name}.");

        return back()->with('success', 'Recurso eliminado correctamente.');
    }

    /** Sirve una fotografía. Es contenido del catálogo: cualquier usuario autenticado puede verla. */
    public function image($id)
    {
        $image = ResourceImage::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($image->path), 404);

        return Storage::disk('local')->response($image->path, null, [
            'Content-Type' => $image->mime ?: 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function destroyImage($id)
    {
        $image = ResourceImage::with('resource')->findOrFail($id);
        $resource = $image->resource;
        $this->authorizeManage($resource);
        $wasCover = $image->is_cover;

        Storage::disk('local')->delete($image->path);
        $image->delete();

        // Si se borró la portada, la siguiente fotografía pasa a ser la portada.
        if ($wasCover) {
            $resource->images()->first()?->update(['is_cover' => true]);
        }

        ActivityLog::record('recurso.imagen_eliminada', "Eliminó una fotografía de {$resource->name}.", $resource);

        return back()->with('success', 'Fotografía eliminada.');
    }

    public function setCover($id)
    {
        $image = ResourceImage::with('resource')->findOrFail($id);
        $this->authorizeManage($image->resource);

        ResourceImage::where('resource_id', $image->resource_id)->update(['is_cover' => false]);
        $image->update(['is_cover' => true]);

        return back()->with('success', 'Portada actualizada.');
    }
}
