<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;

class ProfilePhotoController extends Controller
{
    private const MAX_SIDE = 400;

    // Opening a bigger picture can use up PHP's memory, even when the file itself is small.
    private const MAX_PIXELS = 16_000_000;

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_photo' => ['required', File::image()->max(5120)],
        ]);

        $user = $request->user();
        $path = 'profile-photos/'.Str::random(40).'.webp';
        $stored = Storage::disk(config('filesystems.uploads_public'))->put($path, $this->toWebp($validated['profile_photo']));

        if ($stored === false) {
            abort(500, 'The profile photo could not be stored. Please try again.');
        }

        $previousPhoto = $user->profile_photo_path;
        $user->update(['profile_photo_path' => $path]);

        if ($previousPhoto) {
            Storage::disk(config('filesystems.uploads_public'))->delete($previousPhoto);
        }

        return back()->with('status', 'Profile photo updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $photo = $user->profile_photo_path;

        if ($photo) {
            $user->update(['profile_photo_path' => null]);
            Storage::disk(config('filesystems.uploads_public'))->delete($photo);
        }

        return back()->with('status', 'Profile photo removed.');
    }

    /** Shrinks the photo to fit MAX_SIDE, keeping its shape, and encodes it as WebP. */
    private function toWebp(UploadedFile $file): string
    {
        $size = @getimagesize($file->getRealPath());

        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['profile_photo' => 'This image is too large or damaged. Please choose another photo.']);
        }

        $image = @imagecreatefromstring($file->getContent());

        if ($image === false) {
            throw ValidationException::withMessages(['profile_photo' => 'This image is too large or damaged. Please choose another photo.']);
        }

        imagepalettetotruecolor($image);
        $scale = self::MAX_SIDE / max($size[0], $size[1]);

        if ($scale < 1) {
            $image = imagescale($image, (int) round($size[0] * $scale), (int) round($size[1] * $scale));
        }

        imagesavealpha($image, true);
        ob_start();
        imagewebp($image, null, 80);

        return ob_get_clean();
    }
}
