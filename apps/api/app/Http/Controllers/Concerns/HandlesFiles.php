<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CustomerFile;
use App\Models\TaskAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Taking in and handing out files, the same way for tasks and customers.
 */
trait HandlesFiles
{
    private function validFile(Request $request): UploadedFile
    {
        $request->validate([
            'file' => [
                'required', 'file', 'max:'.TaskAttachment::MAX_KB,
                // Both the content and the name must be an allowed type
                'mimes:'.implode(',', TaskAttachment::EXTENSIONS),
                'extensions:'.implode(',', TaskAttachment::EXTENSIONS),
            ],
        ], [
            'file.max' => 'Files can be up to '.(TaskAttachment::MAX_KB / 1024).' MB.',
            'file.mimes' => 'That type of file isn\'t supported. Use images, PDFs, Office documents, text or CSV files.',
            'file.extensions' => 'That type of file isn\'t supported. Use images, PDFs, Office documents, text or CSV files.',
        ]);

        return $request->file('file');
    }

    /**
     * Put the file on the disk and return what to save about it.
     *
     * @return array{disk: string, path: string, name: string, mime: string, size: int}
     */
    private function storeFile(UploadedFile $file, string $folder): array
    {
        $extension = $file->guessExtension() ?: strtolower($file->getClientOriginalExtension());

        return [
            'disk' => TaskAttachment::DISK,
            'path' => $file->storeAs($folder, Str::uuid().'.'.$extension, TaskAttachment::DISK),
            'name' => $this->cleanName($file->getClientOriginalName()),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ];
    }

    /**
     * The file itself. Reached through a signed link, so it needs no token.
     * Images open in the browser; everything else downloads.
     */
    private function sendFile(Request $request, TaskAttachment|CustomerFile $file): StreamedResponse
    {
        $inline = $file->isImage() && ! $request->boolean('download');

        return Storage::disk($file->disk)->response($file->path, $file->name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=3600',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * The name as uploaded, without folders or control characters.
     */
    private function cleanName(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name))) ?? '');

        return Str::limit($name !== '' ? $name : 'file', 180, '');
    }
}
