<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower($request->email)]);
        }
        $data = $request->validate([
            'email' => 'required|string|email|max:255|unique:users,email',
            'name' => 'sometimes|required|string|max:60',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Use a password of at most 72 bytes.']);
        }
        $data['name'] ??= Str::limit(Str::before($data['email'], '@'), 60, '');
        $user = User::create($data);

        return response()->json(['token' => $user->createToken('Habit+')->plainTextToken], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'password' => 'required|string|max:72']);
        $user = User::where('email', Str::lower($data['email']))->first();
        if (! $user || ! $user->active || strlen($data['password']) > 72 || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        return response()->json(['token' => $user->createToken('Habit+')->plainTextToken]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
