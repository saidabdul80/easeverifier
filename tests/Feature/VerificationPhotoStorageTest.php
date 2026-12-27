<?php

use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\VerificationService;
use App\Services\Verification\VerificationPhotoStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.verification_photos.disk' => 's3',
        'services.verification_photos.url_ttl_minutes' => 15,
        'filesystems.disks.s3.bucket' => 'test-bucket',
    ]);

    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration) => 'https://test-bucket.s3.eu-west-1.amazonaws.com/'.$path
            .'?X-Amz-Expires='.(int) round(now()->diffInSeconds($expiration)).'&X-Amz-Signature=fake'
    );
});

function fakeJpegBase64(): string
{
    return base64_encode("\xFF\xD8\xFF\xE0".str_repeat('photo-bytes', 50));
}

function createPhotoVerification(array $responseData, string $reference = 'VER-PHOTO-001'): VerificationRequest
{
    $service = VerificationService::updateOrCreate(['slug' => 'nin'], [
        'name' => 'NIN Verification',
        'description' => 'Test',
        'default_price' => 100,
        'cost_price' => 0,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    return VerificationRequest::create([
        'user_id' => User::factory()->create()->id,
        'verification_service_id' => $service->id,
        'reference' => $reference,
        'search_parameter' => '12345678901',
        'request_data' => [],
        'response_data' => $responseData,
        'amount_charged' => 100,
        'status' => 'completed',
        'source' => 'api',
        'completed_at' => now(),
    ]);
}

it('stores base64 photos in object storage and serves 15 minute signed urls', function () {
    $verification = createPhotoVerification([
        'first_name' => 'Ada',
        'nin' => '12345678901',
        'photo' => fakeJpegBase64(),
    ]);

    $raw = json_decode($verification->getRawOriginal('response_data'), true);

    expect($raw['first_name'])->toBe('Ada')
        ->and($raw['photo'])->toStartWith(VerificationPhotoStore::MARKER_PREFIX.'verification-photos/')
        ->and($raw['photo'])->toEndWith('.jpg');

    $path = substr($raw['photo'], strlen(VerificationPhotoStore::MARKER_PREFIX));
    expect($path)->toMatch('#^verification-photos/client-'.$verification->user_id.'/\d{4}/\d{2}/ver-photo-001-photo-[a-z0-9]{10}\.jpg$#');
    Storage::disk('s3')->assertExists($path);
    expect(Storage::disk('s3')->get($path))->toStartWith("\xFF\xD8\xFF");

    $data = $verification->fresh()->response_data;

    expect($data['first_name'])->toBe('Ada')
        ->and($data['nin'])->toBe('12345678901')
        ->and($data['photo'])->toStartWith('https://test-bucket.s3.eu-west-1.amazonaws.com/'.$path)
        ->and($data['photo'])->toContain('X-Amz-Expires=900');
});

it('moves nested and data-uri photos from raw provider payloads', function () {
    $verification = createPhotoVerification([
        'status' => true,
        'data' => [
            'firstName' => 'Ada',
            'image' => 'data:image/jpeg;base64,'.fakeJpegBase64(),
            'signature' => base64_encode("\x89PNG\r\n\x1A\n".str_repeat('sig', 60)),
        ],
    ]);

    $raw = json_decode($verification->getRawOriginal('response_data'), true);

    expect($raw['data']['image'])->toStartWith(VerificationPhotoStore::MARKER_PREFIX)
        ->and($raw['data']['signature'])->toStartWith(VerificationPhotoStore::MARKER_PREFIX)
        ->and($raw['data']['signature'])->toEndWith('.png')
        ->and($raw['data']['firstName'])->toBe('Ada');

    expect(Storage::disk('s3')->allFiles())->toHaveCount(2);
});

it('leaves long non-image strings untouched', function () {
    $longText = base64_encode(str_repeat('not an image ', 40));

    $verification = createPhotoVerification(['address' => str_repeat('Lagos ', 40), 'blob' => $longText]);

    expect($verification->fresh()->response_data)->toBe(['address' => str_repeat('Lagos ', 40), 'blob' => $longText])
        ->and(Storage::disk('s3')->allFiles())->toBe([]);
});

it('does not persist signed urls or re-upload when a hydrated payload is saved again', function () {
    $verification = createPhotoVerification(['first_name' => 'Ada', 'photo' => fakeJpegBase64()]);
    $marker = json_decode($verification->getRawOriginal('response_data'), true)['photo'];

    $fresh = $verification->fresh();
    $fresh->update(['response_data' => $fresh->response_data]);

    expect(json_decode($fresh->fresh()->getRawOriginal('response_data'), true)['photo'])->toBe($marker)
        ->and(Storage::disk('s3')->allFiles())->toHaveCount(1);
});

it('switches to any laravel disk through configuration alone', function () {
    config([
        'filesystems.disks.lightsail' => ['driver' => 'local', 'root' => storage_path('framework/testing/lightsail')],
        'services.verification_photos.disk' => 'lightsail',
    ]);
    Storage::fake('lightsail');
    Storage::disk('lightsail')->buildTemporaryUrlsUsing(fn (string $path) => 'https://cdn.example.test/'.$path.'?expires=1&signature=abc');

    $verification = createPhotoVerification(['photo' => fakeJpegBase64()]);

    expect(Storage::disk('lightsail')->allFiles())->toHaveCount(1)
        ->and(Storage::disk('s3')->allFiles())->toBe([])
        ->and($verification->fresh()->response_data['photo'])->toStartWith('https://cdn.example.test/verification-photos/');
});

it('keeps photos inline when the configured disk cannot sign temporary urls', function () {
    config([
        'filesystems.disks.plain' => ['driver' => 'local', 'root' => storage_path('framework/testing/plain')],
        'services.verification_photos.disk' => 'plain',
    ]);
    $photo = fakeJpegBase64();

    expect(createPhotoVerification(['photo' => $photo])->fresh()->response_data['photo'])->toBe($photo);
});

it('keeps photos inline when photo storage is disabled', function () {
    config(['services.verification_photos.disk' => '']);
    $photo = fakeJpegBase64();

    $verification = createPhotoVerification(['photo' => $photo]);

    expect($verification->fresh()->response_data['photo'])->toBe($photo);
});

it('migrates existing inline photos gradually and supports a dry run', function () {
    config(['services.verification_photos.disk' => '']);
    $withPhoto = createPhotoVerification(['first_name' => 'Ada', 'photo' => fakeJpegBase64()], 'VER-OLD-1');
    $withoutPhoto = createPhotoVerification(['first_name' => 'Bola'], 'VER-OLD-2');
    $originalUpdatedAt = DB::table('verification_requests')->where('id', $withPhoto->id)->value('updated_at');
    config(['services.verification_photos.disk' => 's3']);

    $this->artisan('verification:migrate-photos', ['--dry-run' => true, '--sleep' => 0])
        ->expectsOutputToContain('Would move 1 photos')
        ->assertSuccessful();

    expect(Storage::disk('s3')->allFiles())->toBe([])
        ->and(json_decode($withPhoto->fresh()->getRawOriginal('response_data'), true)['photo'])->toBe(fakeJpegBase64());

    $this->artisan('verification:migrate-photos', ['--chunk' => 1, '--sleep' => 0])
        ->expectsOutputToContain('Moved 1 photos')
        ->assertSuccessful();

    $raw = json_decode($withPhoto->fresh()->getRawOriginal('response_data'), true);

    expect($raw['photo'])->toStartWith(VerificationPhotoStore::MARKER_PREFIX.'verification-photos/client-'.$withPhoto->user_id.'/')
        ->and($raw['first_name'])->toBe('Ada')
        ->and(Storage::disk('s3')->allFiles())->toHaveCount(1)
        ->and(DB::table('verification_requests')->where('id', $withPhoto->id)->value('updated_at'))->toBe($originalUpdatedAt)
        ->and($withoutPhoto->fresh()->response_data)->toBe(['first_name' => 'Bola'])
        ->and($withPhoto->fresh()->response_data['photo'])->toStartWith('https://');

    // Running again is a no-op.
    $this->artisan('verification:migrate-photos', ['--sleep' => 0])
        ->expectsOutputToContain('Moved 0 photos')
        ->assertSuccessful();

    expect(Storage::disk('s3')->allFiles())->toHaveCount(1);
});
