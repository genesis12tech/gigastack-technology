<?php

use App\Domain\Identity\Enums\Role;
use App\Livewire\Dev\ComponentGallery;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/**
 * The development gallery: the component library in every state, behind sign-in, never in production.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::Administrator->value));
});

it('shows every component to a signed-in user', function () {
    $this->actingAs($this->admin)->get('/dev/components')
        ->assertOk()
        ->assertSee('<div class="toast is-hidden" id="toast"', false)
        ->assertSee('role="alertdialog"', false)
        ->assertSee('Showing 1–8 of 48 leads')
        ->assertSee('<span class="optional">(4–6)</span>', false);
});

it('sends guests to sign in', function () {
    $this->get('/dev/components')->assertRedirect('/sign-in');
});

it('is not registered outside local and testing', function () {
    expect(file_get_contents(base_path('routes/web.php')))
        ->toContain("if (app()->environment('local', 'testing')) {\n        Route::livewire('/dev/components'");
});

it('confirms a publish with a toast', function () {
    Livewire::actingAs($this->admin)->test(ComponentGallery::class)
        ->call('publish')
        ->assertSet('published', true)
        ->assertDispatched('toast', message: 'Published. The website updates within a minute.');
});

it('offers Undo after removing an image, and Undo restores it', function () {
    Livewire::actingAs($this->admin)->test(ComponentGallery::class)
        ->call('removeImage')
        ->assertSet('imageRemoved', true)
        ->assertDispatched('toast', message: 'Image removed', undo: 'image-restore')
        ->dispatch('image-restore')
        ->assertSet('imageRemoved', false);
});

it('keeps the repeater between its minimum and maximum', function () {
    $gallery = Livewire::actingAs($this->admin)->test(ComponentGallery::class);

    $gallery->call('removeItem', 4)->assertSet('items', 4);
    $gallery->call('addItem')->call('addItem')->call('addItem')->assertSet('items', 6);
});
