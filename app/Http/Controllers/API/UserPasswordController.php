<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;


class UserPasswordController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg',
            'url'  => 'required|string',
            'email_username_phone' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . $file->getClientOriginalName();
            $logoPath = $file->storeAs('logos', $filename, 'public');
            $logoPath = Storage::url($logoPath);
        }

        $item = UserPassword::create([
            'name' => $validated['name'],
            'logo' => isset($logoPath) ? $logoPath : null,
            'url'  => $validated['url'],
            'email_username_phone' => $validated['email_username_phone'],
            'password' => $validated['password'],
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Password created successfully',
            'data' => $item,
        ], 201);
    }


public function password(Request $request)
{
    $userId = Auth::id();

    $passwords = UserPassword::where('user_id', $userId)
        ->latest() // created_at desc
        ->get();

    return response()->json([
        'message' => 'Passwords retrieved successfully',
        'data' => $passwords,
    ], 200);
}


 public function delete($id)
{
    $password = UserPassword::where('id', $id)
        ->where('user_id', Auth::id())
        ->first();

    if (!$password) {
        return response()->json([
            'status'  => false,
            'message' => 'Password not found',
        ], 404);
    }

    // ✅ logo থাকলে delete (public disk এর জন্য path ঠিক করা)
    if ($password->logo) {
        $logoPath = str_replace('/storage/', '', $password->logo);
        $logoPath = str_replace('storage/', '', $logoPath);

        Storage::disk('public')->delete($logoPath);
    }

    $password->delete();

    return response()->json([
        'status'  => true,
        'message' => 'Password deleted successfully',
    ], 200);
}



   public function update(Request $request, $id)
{
    $passwordItem = UserPassword::where('id', $id)
        ->where('user_id', Auth::id())
        ->first();

    if (!$passwordItem) {
        return response()->json([
            'status'  => false,
            'message' => 'Password not found',
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'sometimes|required',
        'logo' => 'sometimes|nullable|file|mimes:jpg,jpeg,png,webp,svg',
        'url'  => 'sometimes|required|string|max:255',
        'email_username_phone' => 'sometimes|required|string',
        'password' => 'sometimes|nullable|string|min:6',
    ]);

    if ($request->hasFile('logo')) {

        // ✅ delete old logo file (DB তে "/storage/logos/.." থাকতে পারে)
        if (!empty($passwordItem->logo)) {
            $oldPath = str_replace('/storage/', '', $passwordItem->logo);
            $oldPath = str_replace('storage/', '', $oldPath);
            Storage::disk('public')->delete($oldPath);
        }

        // ✅ store new logo -> DB তে "/storage/logos/xxx.jpg" রাখবো (create এর মত)
        $file = $request->file('logo');
        $filename = time() . '_' . $file->getClientOriginalName();
        $newPath = $file->storeAs('logos', $filename, 'public'); // "logos/xxx.jpg"
        $passwordItem->logo = Storage::url($newPath);            // "/storage/logos/xxx.jpg"
    }

    if (array_key_exists('name', $validated)) $passwordItem->name = $validated['name'];
    if (array_key_exists('url', $validated)) $passwordItem->url = $validated['url'];
    if (array_key_exists('email_username_phone', $validated)) {
        $passwordItem->email_username_phone = $validated['email_username_phone'];
    }
    if (!empty($validated['password'])) {
        $passwordItem->password = $validated['password'];
    }

    $passwordItem->save();

    return response()->json([
        'status'  => true,
        'message' => 'Password updated successfully',
        'data'    => $passwordItem,
    ], 200);
}



}
