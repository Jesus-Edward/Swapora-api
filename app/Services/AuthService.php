<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
  public function register(array $data, string $ipAddress, ?string $userAgent): array
  {
    return DB::transaction(function () use ($data, $ipAddress, $userAgent) {

      $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
      ]);

      // $user->refresh(); re-fetch the user from the database to ensure all attributes are up-to-date

      $user->forceFill(['last_login_ip' => $ipAddress, 'username' => $this->generateUsername($data['name'])])->save();

      $user->profile()->create([
        'city_id' => null,
        'state_id' => null
      ]);

      $user->loginHistories()->create([
        'ip_address' => $ipAddress,
        'user_agent' => $userAgent,
        'logged_in_at' => now(),
      ]);

      $token = $user->createToken($data['device_name'])->plainTextToken;

      return [
        'user' => $user,
        'token' => $token,
      ];
    });
  }

  public function login(array $data, string $ipAddress, ?string $userAgent): array
  {

    $device_name = $data['device_name'];
    $user = User::where('email', Str::lower(trim($data['email'])))->first();

    if (!$user || !$user->password || !Hash::check($data['password'], $user->password)) {
      throw ValidationException::withMessages([
        'email' => ['The provided credentials are incorrect.'],
      ]);
    }

    if ($user->status !== UserStatus::ACTIVE) {
      throw ValidationException::withMessages([
        'email' => ['Your account is not currently available.'],
      ]);
    }

    return DB::transaction(function () use ($user, $ipAddress, $userAgent, $device_name) {

      $user->forceFill(['last_login_ip' => $ipAddress])->save();

      $user->loginHistories()->create([
        'ip_address' => $ipAddress,
        'user_agent' => $userAgent,
        'logged_in_at' => now(),
      ]);

      $token = $user->createToken($device_name)->plainTextToken;

      return [
        'user' => $user,
        'token' => $token,
      ];
    });
  }

  public function logout(User $user): void
  {
    $currentToken = $user->currentAccessToken();

    if ($currentToken instanceof PersonalAccessToken) {
      $currentToken->delete();
    }
  }

  public function loginWithGoogle(array $googleUser, string $ipAddress, ?string $userAgent, string $device_name): array
  {
    return DB::transaction(function () use (
      $googleUser,
      $ipAddress,
      $userAgent,
      $device_name
    ) {
      // First, look for an existing Google account.
      $user = User::where('google_id', $googleUser['google_id'])->first();

      // If this Google account has never logged in before,
      // check whether its email already belongs to another account.
      if (!$user) {
        $existingUser = User::where('email', $googleUser['email'])->first();

        if ($existingUser) {
          throw ValidationException::withMessages([
            'email' => [
              'An account with this email already exists. '
                . 'Please sign in using your existing method.'
            ],
          ]);
        }

        // Create a new Google-authenticated account.
        $user = new User();

        $user->forceFill([
          'name' => $googleUser['name']
            ?: explode('@', $googleUser['email'])[0],
          'email' => $googleUser['email'],
          'google_id' => $googleUser['google_id'],
          'email_verified_at' => now(),
        ])->save();

        // Create the user's profile.
        $user->profile()->create([]);
      }

      // Prevent suspended/deactivated users from logging in.
      if ($user->status !== UserStatus::ACTIVE) {
        throw ValidationException::withMessages([
          'email' => [
            'Your account is not currently available.'
          ],
        ]);
      }

      // Update the latest login IP.
      $user->forceFill(['last_login_ip' => $ipAddress])->save();

      // Record the successful login.
      $user->loginHistories()->create([
        'ip_address' => $ipAddress,
        'user_agent' => $userAgent,
        'logged_in_at' => now(),
      ]);

      // Issue Sanctum token.
      $token = $user->createToken($device_name)->plainTextToken;

      return [
        'user' => $user,
        'token' => $token,
      ];
    });
  }

  protected function generateUsername(string $name): string
  {
    $base = Str::lower(Str::slug($name, ''));

    $base = $base ?: 'swapora';

    do {
      $username = '@'.$base . random_int(1000, 9999);
    } while (
      User::where('username', $username)->exists()
    );

    return $username;
  }
}
