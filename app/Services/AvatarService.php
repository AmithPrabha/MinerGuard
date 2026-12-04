<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AvatarService
{
    public function replace(User $user, UploadedFile $file): void
    {
        $png = $this->sanitize($file);
        $path = Str::uuid().'.png';
        $disk = Storage::disk('avatars');
        try {
            $disk->put($path, $png);
            $old = DB::transaction(function () use ($user, $path) {
                $locked = User::query()->lockForUpdate()->findOrFail($user->id);
                $old = $locked->avatar_path;
                $locked->avatar_path = $path;
                $locked->saveOrFail();

                return $old;
            }, 3);
        } catch (Throwable $error) {
            $this->removeIfUnused($path);
            throw $error;
        }
        if ($old !== null) {
            DB::afterCommit(fn () => $this->removeIfUnused($old));
        }
    }

    private function removeIfUnused(string $path): void
    {
        try {
            if (! User::query()->useWritePdo()->where('avatar_path', $path)->exists()) {
                Storage::disk('avatars')->delete($path);
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function sanitize(UploadedFile $file): string
    {
        $invalid = fn () => ValidationException::withMessages(['avatar' => 'Choose a complete JPEG or PNG up to 2048 × 2048 pixels and 2 MB.']);
        $bytes = $file->get();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw $invalid();
        }
        $size = @getimagesizefromstring($bytes);
        if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) ||
            $size[0] > 2048 || $size[1] > 2048 || $size[0] * $size[1] > 4194304) {
            throw $invalid();
        }
        $warning = false;
        set_error_handler(function () use (&$warning) {
            $warning = true;

            return true;
        });
        try {
            $image = imagecreatefromstring($bytes);
        } finally {
            restore_error_handler();
        }
        if (! $image || $warning) {
            throw $invalid();
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $encoded = imagepng($image);
            $png = ob_get_contents();
        } finally {
            ob_end_clean();
            unset($image);
        }
        if (! $encoded || ! $png || strlen($png) > 20 * 1024 * 1024) {
            throw $invalid();
        }

        return $png;
    }
}
