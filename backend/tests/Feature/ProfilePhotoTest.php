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

    public function test_authenticated_user_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/me/photo', ['photo' => UploadedFile::fake()->image('profile.png')]);

        $response->assertOk()
            ->assertJsonPath('user.name', $user->name)
            ->assertJsonStructure(['user' => ['profile_photo_url']]);
        $this->assertNotEmpty($response->json('user.profile_photo_url'));

        $this->assertNotNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertExists($user->fresh()->profile_photo_path);
    }

    public function test_profile_photo_must_be_an_allowed_image_under_two_megabytes(): void
    {
        Storage::fake('public');
        $user = $this->createUser();

        $this->actingAs($user, 'sanctum')
            ->post('/api/me/photo', ['photo' => UploadedFile::fake()->create('document.pdf', 20)])
            ->assertUnprocessable();

        $this->assertNull($user->fresh()->profile_photo_path);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'type' => User::TYPE_PERSON,
            'cpf' => fake()->unique()->numerify('###########'),
        ]);
    }
}
