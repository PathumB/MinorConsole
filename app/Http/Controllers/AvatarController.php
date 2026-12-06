<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Services\AvatarProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    /** Serve the current user's avatar from the private disk with fixed, safe headers. */
    public function show(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;

        abort_if($path === null || ! Storage::disk(AvatarProcessor::DISK)->exists($path), 404);

        return Storage::disk(AvatarProcessor::DISK)->response($path, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',          // fixed: never derived from the file
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function update(UpdateAvatarRequest $request, AvatarProcessor $avatars): RedirectResponse
    {
        $user = $request->user();
        $path = $avatars->store($request->file('avatar'), $user);

        $user->forceFill(['avatar_path' => $path])->save();

        return back()->with('status', 'Profile picture updated.');
    }

    public function destroy(Request $request, AvatarProcessor $avatars): RedirectResponse
    {
        $user = $request->user();
        $avatars->delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return back();
    }
}
