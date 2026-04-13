<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email:rfc'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => __('shopdock.auth.messages.validation_failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $status = Password::broker()->sendResetLink(
            ['email' => $validator->validated()['email']],
            function (User $user, string $token): void {
                Mail::to($user->email)->send(new PasswordResetMail($user, $token));
            }
        );

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => __('shopdock.auth.messages.password_reset_throttled'),
                'meta' => [
                    'csrf_token' => $request->session()->token(),
                ],
            ], 429);
        }

        return response()->json([
            'message' => __('shopdock.auth.messages.password_reset_sent'),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => __('shopdock.auth.messages.validation_failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $status = Password::broker()->reset(
            $validator->validated(),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __('shopdock.auth.messages.password_reset_invalid'),
                'meta' => [
                    'csrf_token' => $request->session()->token(),
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('shopdock.auth.messages.password_reset_success'),
            'meta' => [
                'csrf_token' => $request->session()->token(),
            ],
        ]);
    }
}
