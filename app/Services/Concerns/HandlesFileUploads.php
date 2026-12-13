<?php

namespace App\Services\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

trait HandlesFileUploads
{
    /**
     * Upload a file and return its storage path.
     */
    protected function uploadFile(UploadedFile $file, string $directory, string $disk = 'public'): string {
        $path = $file->store($directory, $disk);

        if ($path === false) {
            throw new RuntimeException('File upload failed.');
        }

        return $path;
    }

    /**
     * Delete a previously uploaded file.
     */
    protected function deleteFile(?string $path, string $disk = 'public'): void {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * Delete multiple uploaded files.
     */
    protected function deleteFiles(array $paths, string $disk = 'public'): void {
        foreach ($paths as $path) {
            $this->deleteFile($path, $disk);
        }
    }
}