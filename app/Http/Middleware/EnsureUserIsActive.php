<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // \Log::info('Avatar upload inspection', [
        //     'content_type' => $request->header('Content-Type'),
        //     'has_file' => $request->hasFile('avatar'),
        //     'file' => $request->file('avatar') ? [
        //         'name' => $request->file('avatar')->getClientOriginalName(),
        //         'client_mime' => $request->file('avatar')->getClientMimeType(),
        //         'detected_mime' => $request->file('avatar')->getMimeType(),
        //         'size' => $request->file('avatar')->getSize(),
        //         'error' => $request->file('avatar')->getError(),
        //     ] : null,
        // ]);

        if ($user->status !== UserStatus::ACTIVE) {

            // Revoke every active Sanctum token belonging to this user.
            $user->tokens()->delete();

            return response()->json([
                'message' => 'Your account is not currently available.',
            ], 403);
        }

        return $next($request);
    }
}
