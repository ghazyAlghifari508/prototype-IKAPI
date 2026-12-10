<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterBuyerRequest;
use App\Models\User;
use App\Support\RegistrationNotifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buyer registration (UC-01): creates an active buyer + empty profile, signs the new user in and hands over to
 * the onboarding wizard. Role and status are assigned here, never taken from the request.
 */
class RegisterController extends Controller
{
    public function storeBuyer(RegisterBuyerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $user = DB::transaction(function () use ($data): User {
                $user = new User([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->forceFill([
                    'role' => UserRole::Buyer,
                    'status' => AccountStatus::Active,
                ])->save();

                $user->buyerProfile()->create(['phone' => $data['phone']]);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            // Lost a race against another registration with the same email.
            throw ValidationException::withMessages([
                'email' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            ]);
        }

        event(new Registered($user));

        RegistrationNotifier::send($user);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('onboarding')
            ->with('status', 'Akun berhasil dibuat. Satu langkah lagi: lengkapi profil dan preferensi bacaanmu.');
    }
}
