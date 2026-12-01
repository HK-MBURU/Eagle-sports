<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('admin.profile.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:2048'],
        ]);

        $user->name = $request->name;

        if ($request->hasFile('avatar')) {
            // Delete old avatar
            if ($user->avatar) {
                $old = public_path('images/' . $user->avatar);
                if (file_exists($old)) unlink($old);
            }
            $dir = public_path('images/avatars');
            File::ensureDirectoryExists($dir);
            $filename = 'user_' . $user->id . '_' . uniqid() . '.' . $request->file('avatar')->getClientOriginalExtension();
            $request->file('avatar')->move($dir, $filename);
            $user->avatar = 'avatars/' . $filename;
        }

        $user->save();

        return redirect()->route('admin.profile.edit')->with('success', 'Profile updated successfully.');
    }

    public function removeAvatar()
    {
        $user = Auth::user();
        if ($user->avatar) {
            $path = public_path('images/' . $user->avatar);
            if (file_exists($path)) unlink($path);
            $user->avatar = null;
            $user->save();
        }
        return redirect()->route('admin.profile.edit')->with('success', 'Profile photo removed.');
    }
}
