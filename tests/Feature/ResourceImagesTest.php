<?php

namespace Tests\Feature;

use App\Models\Resource;
use App\Models\ResourceImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ResourceImagesTest extends CistepTestCase
{
    private function form(array $over = []): array
    {
        return $over + [
            'name' => 'Lab Foto', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 10,
            'opening_time' => '08:00', 'closing_time' => '18:00', 'open_days' => [1, 2, 3, 4, 5],
        ];
    }

    public function test_admin_uploads_images_and_the_first_one_is_the_cover(): void
    {
        $this->actingAs($this->tecnico)->post('/recursos', $this->form([
            'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.png', 640, 480)],
        ]))->assertSessionHas('success');

        $resource = Resource::where('name', 'Lab Foto')->first();
        $this->assertCount(2, $resource->images);
        $this->assertTrue($resource->images->first()->is_cover);
        Storage::disk('local')->assertExists($resource->images->first()->path);
        // Nunca queda en el disco público.
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_image_validation_rejects_wrong_type_size_and_dimensions(): void
    {
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => [UploadedFile::fake()->create('x.php', 5)]]))
            ->assertSessionHasErrors('images.0');
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => [UploadedFile::fake()->image('big.jpg', 800, 600)->size(4000)]]))
            ->assertSessionHasErrors('images.0');
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => [UploadedFile::fake()->image('tiny.jpg', 50, 50)]]))
            ->assertSessionHasErrors('images.0');
        $this->assertSame(0, ResourceImage::count());
    }

    public function test_edit_adds_images_changes_cover_and_deletes_safely(): void
    {
        $this->actingAs($this->tecnico)->put("/recursos/{$this->lab->id}", $this->form([
            'name' => $this->lab->name, 'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)],
        ]))->assertSessionHas('success');

        [$first, $second] = $this->lab->fresh()->images;
        $this->actingAs($this->tecnico)->post("/recursos/imagenes/{$second->id}/portada")->assertSessionHas('success');
        $this->assertTrue($second->fresh()->is_cover);
        $this->assertFalse($first->fresh()->is_cover);

        // Al borrar la portada, la otra pasa a ser portada.
        $this->actingAs($this->tecnico)->delete("/recursos/imagenes/{$second->id}")->assertSessionHas('success');
        Storage::disk('local')->assertMissing($second->path);
        $this->assertTrue($first->fresh()->is_cover);
    }

    public function test_only_technician_manages_images_but_every_role_can_view_them(): void
    {
        $this->actingAs($this->tecnico)->put("/recursos/{$this->lab->id}", $this->form(['name' => 'Lab Redes', 'images' => [UploadedFile::fake()->image('a.jpg', 800, 600)]]));
        $img = $this->lab->fresh()->images->first();

        foreach (["admin", "gerente", "externo"] as $role) {
            $this->actingAs($this->{$role})->delete("/recursos/imagenes/{$img->id}")->assertForbidden();
            $this->actingAs($this->{$role})->post("/recursos/imagenes/{$img->id}/portada")->assertForbidden();
            $this->actingAs($this->{$role})->post('/recursos', $this->form())->assertForbidden();
            $this->actingAs($this->{$role})->get("/recursos/imagen/{$img->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        auth()->logout();
        session()->flush();
        $this->get("/recursos/imagen/{$img->id}")->assertRedirect('/');
    }

    public function test_catalog_shows_cover_or_default_image_for_every_role(): void
    {
        $this->actingAs($this->tecnico)->put("/recursos/{$this->lab->id}", $this->form(['name' => 'Lab Redes', 'images' => [UploadedFile::fake()->image('a.jpg', 800, 600)]]));
        $img = $this->lab->fresh()->images->first();

        $html = $this->actingAs($this->externo)->get('/recursos')->assertOk()->getContent();
        $this->assertStringContainsString($img->url(), $html);                    // con foto
        $this->assertStringContainsString('data:image/svg+xml;base64', $html);    // Sala Libre: imagen predeterminada
        $this->assertStringContainsString('Lab Redes', $html);
    }

    public function test_deleting_a_resource_removes_its_image_files(): void
    {
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => [UploadedFile::fake()->image('a.jpg', 800, 600)]]));
        $resource = Resource::where('name', 'Lab Foto')->first();
        $path = $resource->images->first()->path;

        $this->actingAs($this->tecnico)->delete("/recursos/{$resource->id}")->assertSessionHas('success');
        Storage::disk('local')->assertMissing($path);
        $this->assertSame(0, ResourceImage::count());
    }

    public function test_maximum_of_eight_images_per_resource(): void
    {
        $files = array_map(fn ($i) => UploadedFile::fake()->image("i$i.jpg", 400, 300), range(1, 9));
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => $files]))->assertSessionHasErrors('images');
    }
}
