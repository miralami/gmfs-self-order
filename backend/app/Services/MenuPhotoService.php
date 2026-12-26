<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Fitur tambahan DM-18: menu photos uploaded by a gerai.
 *
 * Every photo is decoded and written again as a small JPEG. That keeps the menu
 * light on the venue Wi-Fi, drops the location data phones put in photos, and
 * means the stored file is never the bytes the browser sent.
 */
class MenuPhotoService
{
    private const DISK = 'local';

    private const FOLDER = 'foto-menu';

    private const MAX_SIDE = 800;

    /**
     * @return string path on the private disk
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $photo): string
    {
        $source = @imagecreatefromstring((string) $photo->get());

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => 'Foto itu tidak bisa dibaca. Coba foto lain.']);
        }

        $scale = min(1, self::MAX_SIDE / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagejpeg($target, null, 82);
        $path = self::FOLDER.'/'.Str::uuid().'.jpg';
        Storage::disk(self::DISK)->put($path, (string) ob_get_clean());

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function read(?string $path): ?string
    {
        return $path === null ? null : Storage::disk(self::DISK)->get($path);
    }
}
