<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilePhotoController extends Controller
{
    public function show(Request $request)
    {
        $path = $request->user()->profile_photo_path;
        abort_unless($path && str_starts_with($path, 'profile-photos/'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000']]);
        $user = $request->user();
        $previous = $user->profile_photo_path;
        $path = $request->file('photo')->store('profile-photos', 'local');
        abort_unless($path, 500, 'No se pudo guardar la foto. Inténtalo de nuevo.');
        try {
            $user->profile_photo_path = $path;
            $user->save();
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        if ($previous && $previous !== $path && str_starts_with($previous, 'profile-photos/')) {
            Storage::disk('local')->delete($previous);
        }
        return response()->json(['photo_url' => '/perfil/foto?v='.rawurlencode(basename($path))]);
    }
}
