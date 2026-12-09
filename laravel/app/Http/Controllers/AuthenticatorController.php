<?php

namespace App\Http\Controllers;

use App\Models\Sqlite\Setting;
use App\Models\User;
use App\Services\Auth\AuthenticatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthenticatorController extends Controller
{
    private const CODE_RULES = ['required', 'string', 'regex:/\A[0-9]{6}\z/'];

    public function status(Request $request): JsonResponse
    {
        return response()->json(['enabled' => $request->user()->authenticator_enabled_at !== null]);
    }

    public function sendSetupCode(Request $request): JsonResponse
    {
        $user = $request->user();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill([
            'authenticator_setup_email_hash' => $this->emailCodeHash($user, $code),
            'authenticator_pending_secret' => null,
            'authenticator_setup_expires_at' => now()->addMinutes(5),
        ])->save();

        Mail::raw("Your BudgetMaster Authenticator setup code is {$code}. It expires in five minutes.", function ($message) use ($user) {
            $message->to($user->email)->subject('BudgetMaster Authenticator setup');
        });

        return response()->json(['msg' => 'Setup code sent to your email.']);
    }

    public function startSetup(Request $request, AuthenticatorService $authenticator): JsonResponse
    {
        $code = $request->validate(['code' => self::CODE_RULES])['code'];

        $setup = DB::transaction(function () use ($request, $authenticator, $code) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (!$user->authenticator_setup_expires_at?->isFuture()
                || !hash_equals($user->authenticator_setup_email_hash ?? '', $this->emailCodeHash($user, $code))) {
                throw ValidationException::withMessages(['code' => 'Invalid or expired email setup code.']);
            }

            $setup = $authenticator->newSetup($user);
            $user->forceFill([
                'authenticator_setup_email_hash' => null,
                'authenticator_pending_secret' => $setup['secret'],
                'authenticator_setup_expires_at' => now()->addMinutes(10),
            ])->save();

            return $setup;
        });

        return response()->json($setup)->header('Cache-Control', 'no-store');
    }

    public function confirmSetup(Request $request, AuthenticatorService $authenticator): JsonResponse
    {
        $code = $request->validate(['code' => self::CODE_RULES])['code'];

        DB::transaction(function () use ($request, $authenticator, $code) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (!$user->authenticator_setup_expires_at?->isFuture() || !$user->authenticator_pending_secret) {
                throw ValidationException::withMessages(['code' => 'Setup expired. Request a new email setup code.']);
            }

            $step = $authenticator->matchingStep($user->authenticator_pending_secret, $code);
            if ($step === null) {
                throw ValidationException::withMessages(['code' => 'Invalid authenticator code.']);
            }

            $user->forceFill([
                'authenticator_secret' => $user->authenticator_pending_secret,
                'authenticator_enabled_at' => now(),
                'authenticator_last_step' => $step,
                'authenticator_pending_secret' => null,
                'authenticator_setup_expires_at' => null,
            ])->save();
        });

        return response()->json(['enabled' => true]);
    }

    public function login(Request $request, AuthenticatorService $authenticator): JsonResponse
    {
        $input = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => self::CODE_RULES,
        ]);

        $session = DB::transaction(function () use ($input, $authenticator) {
            $user = User::email($input['email'])->lockForUpdate()->first();
            $step = $user?->authenticator_enabled_at
                ? $authenticator->matchingStep($user->authenticator_secret, $input['code'])
                : null;

            if ($step === null || $step <= $user->authenticator_last_step) {
                throw ValidationException::withMessages(['code' => 'Invalid or already used authenticator code.']);
            }

            $user->forceFill(['authenticator_last_step' => $step])->save();
            $token = $user->createToken('BudgetMaster Authenticator', ['*']);

            return [
                'token_type' => 'Bearer',
                'access_token' => $token->accessToken,
                'is_registration_completed' => Setting::isRegistered(),
            ];
        });

        return response()->json($session)->header('Cache-Control', 'no-store');
    }

    private function emailCodeHash(User $user, string $code): string
    {
        return hash_hmac('sha256', "authenticator-setup:{$user->id}:{$code}", config('app.key'));
    }
}
