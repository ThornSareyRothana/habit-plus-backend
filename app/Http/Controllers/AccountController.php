<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const DEFAULTS = [
        'language' => 0, 'unit' => 0, 'notifications' => true, 'quiet' => false,
        'lock' => false, 'hide' => false, 'analytics' => false,
    ];

    public function show(Request $request): array
    {
        $user = $request->user();

        return [
            'name' => $user->name, 'email' => $user->email, 'photo' => $user->photo,
            'settings' => ($user->settings ?? []) + self::DEFAULTS,
        ];
    }

    public function update(Request $request): array
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:60',
            'photo' => 'nullable|string|max:500000',
            'settings' => 'sometimes|array:language,unit,notifications,quiet,lock,hide,analytics',
            'settings.language' => 'integer:strict|between:0,4',
            'settings.unit' => 'integer:strict|between:0,2',
            'settings.notifications' => 'boolean:strict',
            'settings.quiet' => 'boolean:strict',
            'settings.lock' => 'boolean:strict',
            'settings.hide' => 'boolean:strict',
            'settings.analytics' => 'boolean:strict',
        ]);
        if (isset($data['photo'])) {
            $bytes = base64_decode($data['photo'], true);
            $image = $bytes ? @getimagesizefromstring($bytes) : false;
            if (! $image || $image[2] !== IMAGETYPE_PNG || max($image[0], $image[1]) > 256) {
                throw ValidationException::withMessages(['photo' => 'Choose a PNG thumbnail up to 256 pixels.']);
            }
        }
        $user = $request->user();
        if (isset($data['settings'])) {
            $data['settings'] += $user->settings ?? [];
        }
        $user->forceFill($data)->save();

        return $this->show($request);
    }

    public function destroy(Request $request): Response
    {
        DB::transaction(function () use ($request) {
            $request->user()->tokens()->delete();
            $request->user()->delete();
        });

        return response()->noContent();
    }
}
