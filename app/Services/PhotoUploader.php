<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Загрузка и замена фотографии велосипеда на диске public. */
final class PhotoUploader
{
    public function replace(?UploadedFile $photo, ?string $oldPath = null): ?string
    {
        if ($photo === null) {
            return $oldPath;
        }

        $path = $photo->store('', 'bikes');

        if ($oldPath !== null && $oldPath !== false) {
            Storage::disk('bikes')->delete($oldPath);
        }

        return (string) $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('bikes')->delete($path);
        }
    }
}
