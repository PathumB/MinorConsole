<?php

use App\Models\User;
use App\Services\AvatarProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const PHP_PAYLOAD = "<?php system(\$_GET['c']); ?>";

beforeEach(fn () => Storage::fake(AvatarProcessor::DISK));

function realJpegBytes(int $w = 64, int $h = 48): string
{
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
    ob_start();
    imagejpeg($img);

    return ob_get_clean();
}

it('rejects a PHP file renamed to .jpg and stores nothing', function () {
    $user = User::factory()->create();
    $fake = UploadedFile::fake()->createWithContent('shell.jpg', PHP_PAYLOAD);

    actingAsConfirmed($user)
        ->post(route('avatar.update'), ['avatar' => $fake])
        ->assertSessionHasErrors('avatar');

    expect(Storage::disk(AvatarProcessor::DISK)->allFiles())->toBeEmpty();
    expect($user->fresh()->avatar_path)->toBeNull();
});

it('rejects a PHP file with a fake image MIME type and image extension', function () {
    $user = User::factory()->create();
    $fake = UploadedFile::fake()->createWithContent('shell.php.jpg', "GIF89a\n".PHP_PAYLOAD);

    actingAsConfirmed($user)
        ->post(route('avatar.update'), ['avatar' => $fake])
        ->assertSessionHasErrors('avatar');

    expect(Storage::disk(AvatarProcessor::DISK)->allFiles())->toBeEmpty();
});

it('neutralises a polyglot: a real JPEG with PHP appended is re-encoded without the payload', function () {
    $user = User::factory()->create();
    $polyglot = realJpegBytes()."\n".PHP_PAYLOAD;
    $file = UploadedFile::fake()->createWithContent('shell.php.jpg', $polyglot);

    actingAsConfirmed($user)
        ->post(route('avatar.update'), ['avatar' => $file])
        ->assertSessionHasNoErrors();

    $files = Storage::disk(AvatarProcessor::DISK)->allFiles();
    expect($files)->toHaveCount(1);

    $stored = $files[0];
    $bytes = Storage::disk(AvatarProcessor::DISK)->get($stored);

    expect($stored)->toMatch('/\A[0-9a-f-]{36}\.jpg\z/')   // random name, forced extension
        ->and($stored)->not->toContain('shell')            // client file name ignored
        ->and($bytes)->not->toContain('<?php')             // payload gone
        ->and($bytes)->not->toContain('system(')
        ->and(getimagesizefromstring($bytes)[2])->toBe(IMAGETYPE_JPEG)
        ->and(getimagesizefromstring($bytes)[0])->toBe(AvatarProcessor::SIZE);

    expect($user->fresh()->avatar_path)->toBe($stored);
});

it('strips PHP hidden in a JPEG comment segment', function () {
    $jpeg = realJpegBytes();
    $comment = "\xFF\xFE".pack('n', strlen(PHP_PAYLOAD) + 2).PHP_PAYLOAD;
    $withComment = substr($jpeg, 0, 2).$comment.substr($jpeg, 2); // insert after SOI
    expect($withComment)->toContain('<?php');

    actingAsConfirmed(User::factory()->create())
        ->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->createWithContent('a.jpg', $withComment)])
        ->assertSessionHasNoErrors();

    $bytes = Storage::disk(AvatarProcessor::DISK)->get(Storage::disk(AvatarProcessor::DISK)->allFiles()[0]);
    expect($bytes)->not->toContain('<?php');
});

it('rejects oversize files and SVG', function () {
    $user = User::factory()->create();

    actingAsConfirmed($user)
        ->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('big.jpg')->size(3000)])
        ->assertSessionHasErrors('avatar');

    actingAsConfirmed($user)
        ->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])
        ->assertSessionHasErrors('avatar');
});

it('replaces and deletes the previous avatar', function () {
    $user = User::factory()->create();

    actingAsConfirmed($user)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('a.png', 100, 100)]);
    $first = $user->fresh()->avatar_path;

    actingAsConfirmed($user->fresh())->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('b.jpg', 100, 100)]);

    expect(Storage::disk(AvatarProcessor::DISK)->exists($first))->toBeFalse()
        ->and(Storage::disk(AvatarProcessor::DISK)->allFiles())->toHaveCount(1);
});

it('serves the avatar with fixed safe headers', function () {
    $user = User::factory()->create();
    actingAsConfirmed($user)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('a.jpg', 100, 100)]);

    actingAsConfirmed($user->fresh())
        ->get(route('avatar.show'))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('never stores uploads under public/', function () {
    expect(config('filesystems.disks.avatars.root'))->not->toContain('public');
});

it('requires login to upload', function () {
    $this->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('a.jpg')])
        ->assertRedirect(route('login'));
});
