<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{


public function register(Request $request)
{
    try {

        // Validation
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ], [
            'name.required'     => 'Name is required',
            'email.required'    => 'Email is required',
            'email.email'       => 'Please provide a valid email address',
            'email.unique'      => 'This email is already registered',
            'password.required' => 'Password is required',
            'password.min'      => 'Password must be at least 6 characters',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Create User
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Create Sanctum Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Registration successful',
             'access_token' => $token,
                'token_type'   => 'Bearer',
            'data'    => [
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
               
            ]
        ], 201);

    } catch (\Exception $e) {

        return response()->json([
            'status'  => false,
            'message' => 'Server error occurred',
            'error'   => $e->getMessage(),
        ], 500);
    }
}




public function login(Request $request)
{
    try {

        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => 'Email must be provided.',
            'email.email'    => 'Please enter a valid email.',
            'password.required' => 'Password must be provided.',
            'password.min' => 'Password must be at least 6 characters long.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // ✅ Find user
        $user = User::where('email', $request->email)->first();

        // ✅ Check user & password
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Incorrect email or password.',
            ], 401);
        }

        // ✅ (Optional) পুরাতন টোকেন ডিলিট
        $user->tokens()->delete();

        // ✅ Create token
        $token = $user->createToken('auth_token')->plainTextToken;


        return response()->json([
            'status'  => true,
            'message' => 'Login successful.',
            'access_token' => $token,
                'token_type'   => 'Bearer',
            'data' => [
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
                
            ]
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'status'  => false,
            'message' => 'There was a server problem.',
            'error'   => $e->getMessage(), 
        ], 500);
    }
}




public function profile(Request $request)
{
    $user = $request->user();

    return response()->json([
        'status'  => true,
        'message' => 'প্রোফাইল তথ্য পাওয়া গেছে',
        'data'    => [
            'id'            => $user->id,
            'name'          => $user->name,
            'email'         => $user->email,
            'profile_image' => $user->profile_image,
            'created_at'    => $user->created_at,
        ],
    ], 200);
}







public function updateProfile(Request $request)
{
    try {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name'          => 'sometimes|required|string|max:255',
            'profile_image' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error occurred',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Update name
        if ($request->has('name')) {
            $user->name = $request->name;
        }

        // Save image inside public/uploads/profile_images
        if ($request->hasFile('profile_image')) {

            // Delete old image
            if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                unlink(public_path($user->profile_image));
            }

            $file = $request->file('profile_image');

            $fileName = 'profile_' . time() . '.' . $file->getClientOriginalExtension();

            $file->move(public_path('uploads/profile_images'), $fileName);

            $user->profile_image = 'uploads/profile_images/' . $fileName;
        }

        $user->save();

      return response()->json([
    'status'  => true,
    'message' => 'Profile updated successfully',
    'data'    => [
        'id'            => $user->id,
        'name'          => $user->name,
        'email'         => $user->email,

      'profile_image' => $user->profile_image,

        'created_at'    => $user->created_at,
    ]
], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => 'Server error occurred',
        ], 500);
    }
}



public function changePassword(Request $request)
{
    try {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:6|different:current_password',
            'confirm_password' => 'required|string|same:new_password',
        ], [
            'current_password.required' => 'Current password is required',
            'new_password.required'     => 'New password is required',
            'new_password.min'          => 'New password must be at least 6 characters',
            'new_password.different'    => 'New password must be different from current password',
            'confirm_password.required' => 'Confirm password is required',
            'confirm_password.same'     => 'Confirm password does not match',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // ✅ current password check
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Current password is incorrect',
            ], 401);
        }

        // ✅ update password
        $user->password = Hash::make($request->new_password);
        $user->save();

        // ✅ optional: সব ডিভাইস থেকে logout করতে চাইলে uncomment করো
        // $user->tokens()->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Password changed successfully',
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => 'Server error occurred',
            'error'   => $e->getMessage(),
        ], 500);
    }
}








}
