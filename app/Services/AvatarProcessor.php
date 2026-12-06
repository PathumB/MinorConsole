<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns an untrusted upload into a safe avatar.
 *
 * The central idea: we never store the uploaded bytes. We DECODE the upload into
 * raw pixels with GD and ENCODE a brand-new JPEG. Anything that is not pixel data
 * (PHP code, EXIF/comments, polyglot trailers) cannot survive that round trip.
 * Even if it did, the file is stored outside the web root, under a random server-chosen
 * name with a forced .jpg extension, and is served by a controller with fixed headers.
 */
class AvatarProcessor
{
    public const DISK = 'avatars';

    public const SIZE = 400;                 // output is a SIZE x SIZE square

    public const MAX_SOURCE_PIXELS = 9_000_000;

    public function store(UploadedFile $file, User $user): string
    {
        $bytes = $file->get();                         // client file name is never used
        $info = @getimagesizefromstring($bytes);       // sniffs real content, not the extension

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw $this->invalid('The file is not a valid JPEG or PNG image.');
        }

        if ($info[0] * $info[1] > self::MAX_SOURCE_PIXELS) {
            throw $this->invalid('The image dimensions are too large.');
        }

        $source = @imagecreatefromstring($bytes);      // fails for anything that is not decodable pixels

        if ($source === false) {
            throw $this->invalid('The image could not be processed.');
        }

        $jpeg = $this->reencode($source);
        $path = Str::uuid()->toString().'.jpg';        // random name, forced extension

        Storage::disk(self::DISK)->put($path, $jpeg);

        $this->delete($user->avatar_path);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    private function reencode(\GdImage $source): string
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);

        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // flatten PNG transparency

        // centre-crop to a square and scale: output pixels are freshly generated
        imagecopyresampled($canvas, $source, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($canvas, null, 85);
        $out = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        return $out;
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['avatar' => $message]);
    }
}
