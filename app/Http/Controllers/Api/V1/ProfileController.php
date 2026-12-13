<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    // /** @var \Illuminate\Contracts\Filesystem\FileSystemAdapter $disk */
    public function update(
        UpdateProfileRequest $request,
        ProfileService $profileService
    ): JsonResponse {
        $user = $profileService->update(
            $request->user(),
            $request->validated()
        );

        $profile = $user->profile;

        return response()->json([
            'message' => 'Profile updated successfully.',

            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                ],

                'profile' => [
                    'bio' => $profile->bio,
                    'phone' => $profile->phone,

                    'avatar' => $profile->avatar_path
                        ? Storage::disk('public')->url(
                            $profile->avatar_path
                        )
                        : null,

                    'state' => $profile->state
                        ? [
                            'id' => $profile->state->id,
                            'name' => $profile->state->name,
                        ]
                        : null,

                    'city' => $profile->city
                        ? [
                            'id' => $profile->city->id,
                            'name' => $profile->city->name,
                        ]
                        : null,
                ],
            ],
        ]);
    }

    public function show(Request $request)
    {
        $user = $request->user()->load([
            'profile.state',
            'profile.city',
        ]);

        return response()->json([
            'message' => 'Profile retrieved successfully.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                ],
                'profile' => $user->profile ? [
                    'phone' => $user->profile->phone,
                    'bio' => $user->profile->bio,
                    'avatar' => $user->profile->avatar
                        ? asset('storage/' . $user->profile->avatar)
                        : null,
                    'state' => $user->profile->state,
                    'city' => $user->profile->city,
                ] : null,
            ],
        ]);
    }
}
