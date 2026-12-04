<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadAvatarRequest;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToReadFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function store(UploadAvatarRequest $request, AvatarService $service): RedirectResponse
    {
        $service->replace($request->user(), $request->file('avatar'));

        return to_route('profile')->with('status', 'Profile picture updated.');
    }

    public function show(Request $request): StreamedResponse
    {
        $disk = Storage::disk('avatars');
        $path = $request->user()->avatar_path;
        abort_unless($path, 404);
        try {
            $stream = $disk->readStream($path);
        } catch (UnableToReadFile $error) {
            abort_unless($disk->exists($path), 404);
            throw $error;
        }
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
