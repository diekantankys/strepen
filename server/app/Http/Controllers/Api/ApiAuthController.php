<?php

namespace App\Http\Controllers\Api;

use App\Helpers\LoginAttempt;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiAuthController extends Controller
{
    // API login route
    public function login(Request $request)
    {
        // Validate input
        $validation = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($validation->fails()) {
            return response(['errors' => $validation->errors()], 400);
        }

        // Check credentials and if user is active and not deleted
        [$user, $error, $status] = LoginAttempt::attempt($request->input('email'), $request->input('password'), $request->ip());
        if ($error != null) {
            return response(['errors' => ['email' => [$error]]], $status);
        }

        // Set request user
        $request->setUserResolver(fn () => $user);

        // Try to login user
        return [
            'token' => $user->createToken('API auth token for api')->plainTextToken,
            'user_id' => $user->id, // For backwards compatability
            'user' => new UserResource($user),
        ];
    }

    // API logout route
    public function logout(Request $request)
    {
        // Revoke current used token
        $request->user()->currentAccessToken()->delete();

        // Return success message
        return [
            'message' => 'Your current auth token has been signed out',
        ];
    }
}
