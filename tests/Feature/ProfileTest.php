<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function migrateFreshUsing(): array
    {
        return [
            '--realpath' => true,
            '--path' => array_values(array_filter(glob(database_path('migrations/*.php')),
                fn ($path) => ! str_contains($path, 'seed_initial_production_data'))),
        ];
    }

    private function validProfilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'gender' => 'male',
            'race' => 'malay',
            'state' => 'Selangor',
            'birthdate' => '1995-01-01',
            'occupation' => 'Student',
            'organization' => 'Fen Learn',
        ], $overrides);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('profile_organization_options', json_encode(['Fen Learn']));
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();
        $originalEmail = $user->email;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', $this->validProfilePayload($user));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('TEST USER', $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_profile_update_rejects_avatar_uploads(): void
    {
        Storage::fake('s3');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', $this->validProfilePayload($user, [
                'avatar_file' => UploadedFile::fake()->image('avatar.jpg'),
            ]));

        $response->assertSessionHasErrors('avatar_file');
        $this->assertNull($user->fresh()->avatar);
        Storage::disk('s3')->assertDirectoryEmpty('avatars');
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', $this->validProfilePayload($user));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
