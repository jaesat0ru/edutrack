<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class ProfilePhotoController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_photo' => ['required', File::image()->max(5120)],
        ]);

        $user = $request->user();
        $path = $validated['profile_photo']->store('profile-photos', config('filesystems.uploads_public'));

        if ($path === false) {
            abort(500, 'The profile photo could not be stored. Please try again.');
        }

        $previousPhoto = $user->profile_photo_path;
        $user->update(['profile_photo_path' => $path]);

        if ($previousPhoto) {
            Storage::disk(config('filesystems.uploads_public'))->delete($previousPhoto);
        }

        return back()->with('status', 'Profile photo updated.');
    }
}
