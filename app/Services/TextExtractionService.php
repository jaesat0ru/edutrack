<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TextExtractionService
{
    /**
     * Extract plain text from an uploaded file. Returns null when the format
     * is unsupported or the PDF parser package is not installed.
     */
    public function fromUploadedFile(UploadedFile $file): ?string
    {
        return $this->extract($file->getRealPath(), $file->getClientOriginalExtension());
    }

    /**
     * Extract text from a file stored on the "local" disk (e.g. a Report's file_path).
     */
    public function fromStoredFile(string $path): ?string
    {
        if (! Storage::disk(config('filesystems.uploads'))->exists($path)) {
            return null;
        }

        $temporary = tempnam(sys_get_temp_dir(), 'edutrack-');

        if ($temporary === false) {
            return null;
        }

        file_put_contents($temporary, Storage::disk(config('filesystems.uploads'))->get($path));

        try {
            return $this->extract($temporary, strtolower(pathinfo($path, PATHINFO_EXTENSION)));
        } finally {
            @unlink($temporary);
        }
    }

    private function extract(string $path, string $extension): ?string
    {
        $extension = strtolower($extension);

        if ($extension === 'txt') {
            $text = file_get_contents($path);

            return $text === false || trim($text) === '' ? null : $text;
        }

        if ($extension !== 'pdf') {
            return null;
        }

        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            return null;
        }

        try {
            $parser = new \Smalot\PdfParser\Parser;
            $text = $parser->parseFile($path)->getText();
        } catch (\Throwable) {
            return null;
        }

        return trim($text) === '' ? null : $text;
    }
}
