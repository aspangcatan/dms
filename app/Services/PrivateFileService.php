<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Stores and serves medical files on the private disk. Callers check access first. */
class PrivateFileService
{
    private const DISK = 'medical_documents';

    /**
     * Runs $work in a database transaction. $work receives a function that
     * stores a file and returns its columns; if anything fails, the files
     * stored so far are removed along with the database changes.
     *
     * @template T
     * @param Closure(Closure(UploadedFile, string): array): T $work
     * @return T
     */
    public function transaction(Closure $work): mixed
    {
        $stored = [];
        $store = function (UploadedFile $file, string $folder) use (&$stored): array {
            $attributes = $this->store($file, $folder);
            $stored[] = $attributes['storage_path'];

            return $attributes;
        };

        try {
            return DB::transaction(fn () => $work($store));
        } catch (Throwable $exception) {
            rescue(fn () => Storage::disk(self::DISK)->delete($stored));

            throw $exception;
        }
    }

    /** The random name keeps the type only: no patient name ends up on disk. */
    private function store(UploadedFile $file, string $folder): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $name = $file->getClientOriginalName();

        return [
            'original_filename' => mb_strlen($name) > 200 ? mb_substr($name, 0, 190) . '.' . $extension : $name,
            'storage_disk' => self::DISK,
            'storage_path' => $file->storeAs($folder, Str::random(40) . '.' . $extension, self::DISK),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
        ];
    }

    public function display(string $disk, string $path, string $name, string $mimeType, bool $download = false): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, $name, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
        ], $download ? 'attachment' : 'inline');
    }
}
