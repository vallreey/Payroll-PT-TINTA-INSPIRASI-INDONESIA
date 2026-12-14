<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_replace_and_save_their_profile_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile/old-photo.jpg', 'old photo');

        $user = User::factory()->approved()->create([
            'role' => 'super_admin',
            'foto_profil' => 'profile/old-photo.jpg',
        ]);
        $newPhoto = UploadedFile::fake()->image('profile-photo.jpg');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'username' => $user->username,
                'email' => $user->email,
                'foto_profil' => $newPhoto,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $savedPhoto = $user->fresh()->foto_profil;

        $this->assertNotNull($savedPhoto);
        $this->assertStringStartsWith('profile/', $savedPhoto);
        Storage::disk('public')->assertExists($savedPhoto);
        Storage::disk('public')->assertMissing('profile/old-photo.jpg');

        $this->actingAs($user->fresh())
            ->get(route('profile.photo'))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertHeader('cache-control', 'no-store, private');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('src="'.route('profile.photo').'"', false);
    }

    public function test_profile_photo_route_does_not_expose_files_outside_profile_directory(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/private.jpg', 'private');

        $user = User::factory()->approved()->create([
            'role' => 'super_admin',
            'foto_profil' => 'documents/private.jpg',
        ]);

        $this->actingAs($user)
            ->get(route('profile.photo'))
            ->assertNotFound();
    }

    public function test_invalid_profile_photo_does_not_replace_the_saved_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile/old-photo.jpg', 'old photo');

        $user = User::factory()->approved()->create([
            'role' => 'super_admin',
            'foto_profil' => 'profile/old-photo.jpg',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'username' => $user->username,
                'email' => $user->email,
                'foto_profil' => UploadedFile::fake()->create('profile-photo.svg', 10, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors('foto_profil');

        $this->assertSame('profile/old-photo.jpg', $user->fresh()->foto_profil);
        Storage::disk('public')->assertExists('profile/old-photo.jpg');
    }

    public function test_profile_page_displays_the_photo_crop_controls(): void
    {
        $user = User::factory()->approved()->create(['role' => 'super_admin']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('foto-profil-crop-dialog')
            ->assertSee('profile-photo-zoom');
    }
}
