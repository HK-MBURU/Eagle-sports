<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ProfileApiController extends Controller
{
    /** GET /api/auth/me — return current user with avatar_url */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => $this->userPayload($user),
        ]);
    }

    /** POST /api/auth/profile — upload avatar (multipart/form-data) */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,jpg,png,webp,gif|max:2048',
        ]);

        $user = $request->user();

        // Delete old avatar file if it exists
        if ($user->avatar) {
            $old = public_path('images/' . $user->avatar);
            if (file_exists($old)) {
                unlink($old);
            }
        }

        $dir = public_path('images/avatars');
        File::ensureDirectoryExists($dir);

        $file = $request->file('avatar');
        $filename = 'avatar_' . $user->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        $user->avatar = 'avatars/' . $filename;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated.',
            'data'    => $this->userPayload($user),
        ]);
    }

    /** DELETE /api/auth/profile/avatar — remove avatar */
    public function removeAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            $full = public_path('images/' . $user->avatar);
            if (file_exists($full)) {
                unlink($full);
            }
            $user->avatar = null;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile photo removed.',
            'data'    => $this->userPayload($user),
        ]);
    }

    private function userPayload($user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role,
            'avatar_url' => $user->avatar_url,
        ];
    }
}
