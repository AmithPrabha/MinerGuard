<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('avatars');
    }

    public function test_php_bytes_disguised_as_jpeg_leave_previous_avatar_intact(): void
    {
        $user = User::factory()->create(['avatar_path' => 'previous.png']);
        $disk = Storage::disk('avatars');
        $disk->put('previous.png', 'prior bytes');
        $payload = '<?php /* inert upload marker */ ?>';
        $file = UploadedFile::fake()->createWithContent('portrait.jpg', $payload);
        $this->actingAs($user)->postJson('/profile/avatar', ['avatar' => $file])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->assertSame(['previous.png'], $disk->allFiles());
        $this->assertSame('prior bytes', $disk->get('previous.png'));
        $this->assertSame('previous.png', $user->fresh()->avatar_path);
        $this->assertFileDoesNotExist(public_path('uploads/portrait.jpg'));
        $this->assertFileDoesNotExist(public_path('storage/portrait.jpg'));
    }

    public function test_jpeg_is_rebuilt_and_replaced_by_private_png(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $jpeg = UploadedFile::fake()->image('portrait.jpg', 12, 15)->get();
        $marker = '<?php /* trailing inert marker */ ?>';
        $file = UploadedFile::fake()->createWithContent('../unsafe.php.jpg', $jpeg.$marker);
        $this->postJson('/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('original.php', $jpeg)])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->post('/profile/avatar', ['avatar' => $file])->assertRedirect(route('profile'));
        $path = $user->refresh()->avatar_path;
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $path);
        $png = Storage::disk('avatars')->get($path);
        $this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($png)[2]);
        $this->assertStringNotContainsString($marker, $png);
        $this->assertNotSame($jpeg.$marker, $png);
        $response = $this->get('/profile/avatar');
        $response->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($png, $response->streamedContent());
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('second.png')])->assertRedirect();
        Storage::disk('avatars')->assertMissing($path);
        Storage::disk('avatars')->assertExists($user->refresh()->avatar_path);
        $this->actingAs(User::factory()->create())->get('/profile/avatar?path='.$path)->assertNotFound();
    }

    public function test_failed_database_update_cleans_new_file(): void
    {
        $user = User::factory()->create(['avatar_path' => 'original.png']);
        Storage::disk('avatars')->put('original.png', 'original');
        User::updating(fn () => throw new \RuntimeException('Simulated database failure'));
        $this->actingAs($user)->postJson('/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.png')])->assertServerError();
        $this->assertSame(['original.png'], Storage::disk('avatars')->allFiles());
        $this->assertSame('original.png', $user->fresh()->avatar_path);
    }

    public function test_invalid_uploads_leave_storage_empty(): void
    {
        $this->actingAs(User::factory()->create());
        $png = UploadedFile::fake()->image('real.png')->get();
        foreach ([null, UploadedFile::fake()->createWithContent('x.svg', '<svg/>'), UploadedFile::fake()->image('wide.png', 2049, 1), UploadedFile::fake()->createWithContent('large.jpg', str_repeat('a', 2097153)), UploadedFile::fake()->createWithContent('broken.png', substr($png, 0, 32))] as $bad) {
            $this->postJson('/profile/avatar', ['avatar' => $bad])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }
}
