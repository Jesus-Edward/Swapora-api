<?php

namespace App\Services;

use App\Models\City;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProfileService
{
    public function update(User $user, array $data): User
    {
        $avatar = $data['avatar'] ?? null;

        unset($data['avatar']);

        $oldAvatarPath = $user->profile?->avatar;
        $newAvatarPath = null;

        if ($avatar instanceof UploadedFile) {
            $newAvatarPath = $avatar->store('avatars', 'public');
        }

        try {
            DB::transaction(function () use (
                $user,
                $data,
                $newAvatarPath
            ) {
                // Update user account information.
                $emailChanged = $user->email !== $data['email'];

                $user->name = $data['name'];
                $user->email = $data['email'];

                // Generate username only when one doesn't exist.
                if (blank($user->username)) {
                    $user->username = $this->generateUsername(
                        $data['name']
                    );
                }

                // Require email reverification if the email changes.
                if ($emailChanged) {
                    $user->email_verified_at = null;
                }

                $user->save();

                $city = null;
                // Resolve or create the city within the selected state.
                if ($data['city'] && $data['state_id']) {
                    $city = City::firstOrCreate([
                        'state_id' => $data['state_id'],
                        'name' => $data['city'],
                    ]);
                }

                // Retrieve or create the user's profile.
                $profile = $user->profile()->firstOrCreate();

                $profile->forceFill([
                    'bio' => $data['bio'] ?? null,
                    'phone' => $data['phone'],
                    'state_id' => $data['state_id'] ?? null,
                    'city_id' => $city->id ?? null,
                ]);

                if ($newAvatarPath) {
                    $profile->avatar = $newAvatarPath;
                }

                $profile->save();
            });

        } catch (Throwable $exception) {
            // Remove the newly uploaded file if the DB update fails.
            if ($newAvatarPath) {
                Storage::disk('public')->delete($newAvatarPath);
            }

            throw $exception;
        }

        // Delete the previous avatar only after a successful DB update.
        if ($newAvatarPath && $oldAvatarPath) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        return $user->load([
            'profile.state',
            'profile.city',
        ]);
    }

    private function generateUsername(string $name): string
    {
        $base = Str::slug($name, '');

        $base = $base ?: 'swapora';

        $base = Str::limit($base, 30, '');

        do {
            $username = $base . random_int(1000, 999999);
        } while (
            User::where('username', $username)->exists()
        );

        return $username;
    }
}