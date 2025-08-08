<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Http\Traits\ResponseApi;
use App\Notifications\VerifyApiEmail;

class AuthController extends Controller
{
    use ResponseApi;

    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'phone'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error(['errors' => $validator->errors()], 422);
        }

        // Validasi domain email
        $allowedDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
        $emailDomain = strtolower(substr(strrchr($request->email, '@'), 1));
        if (!in_array($emailDomain, $allowedDomains)) {
            return $this->error(['message' => 'Email tidak valid. Gunakan email gmail, yahoo, outlook, atau hotmail.'], 422);
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
        ]);

        // Kirim email verifikasi custom
        $user->notify(new VerifyApiEmail());

        return $this->success(['message' => 'Registrasi berhasil. Silakan cek email Anda untuk verifikasi.'], 201);
    }

    public function login(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email'    => 'required|email',
        'password' => 'required|string',
    ]);

    if ($validator->fails()) {
        return $this->error(['errors' => $validator->errors()], 422);
    }

    $user = User::where('email', $request->email)->first();

        // Cek akun Google
    if ($user && $user->google_id && !$user->password) {
            return $this->error(['message' => 'Silakan login menggunakan Google.'], 403);
    }

        if (!$user) {
            return $this->error(['message' => 'Email tidak terdaftar.'], 404);
        }

        if (!Hash::check($request->password, $user->password)) {
            return $this->error(['message' => 'Password salah.'], 401);
        }

        if (!$user->hasVerifiedEmail()) {
            return $this->error(['message' => 'Email belum diverifikasi. Silakan cek email Anda.'], 403);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return $this->success([
            'message' => 'Login berhasil',
        'token'   => $token,
        'user'    => $user,
    ]);
}

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $otp = $this->otpService->generateOtp($request->email);

        return $this->success(['message' => 'OTP sent successfully', 'otp' => $otp]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|string',
        ]);

        $isValid = $this->otpService->verifyOtp($request->email, $request->otp);

        if (!$isValid) {
            return $this->success(['message' => 'Invalid or expired OTP'], 422);
        }

        return $this->success(['message' => 'OTP verified successfully']);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(['message' => 'Logged out successfully']);
    }

    public function redirectToGoogle()
{
    try {
        return Socialite::driver('google')->stateless()->redirect();
    } catch (\Exception $e) {
        Log::error('Google Redirect Error', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'message' => 'Google login failed',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            Log::info('Google ID Token:', ['id_token' => $googleUser->id_token]);
            Log::info('Access Token:', ['token' => $googleUser->token]);

            $user = User::updateOrCreate(
                ['email' => $googleUser->getEmail()],
                [
                    'name'      => $googleUser->getName(),
                    'google_id' => $googleUser->getId(),
                    'avatar'    => $googleUser->getAvatar(),
                    'password'  => Hash::make(Str::random(24)),
                    'email_verified_at' => now(), // <-- Tandai verifikasi untuk login Google
                ]
            );

            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->success([
                'message' => 'Google login successful',
                'token'   => $token,
                'user'    => $user,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google Callback Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->success(['message' => 'Google authentication failed', 'error' => $e->getMessage()], 500);
        }
    }


public function loginWithGoogleToken(Request $request)
{
    Log::info('loginWithGoogleToken called', ['request' => $request->all(), 'time' => now()]);
    $request->validate(['token' => 'required|string']);

    try {
        Log::info('Verifying token with Google...', ['id_token' => $request->token]);
        $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $request->token,
        ]);

        if ($response->failed()) {
            Log::error('Token verification failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return response()->json(['message' => 'Invalid Google token'], 401);
        }

        $googleUser = $response->json();
        Log::info('Token verified successfully', ['user' => $googleUser]);

        // Cek apakah user sudah ada
        $user = User::where('email', $googleUser['email'])->first();

        if ($user) {
            if (!$user->google_id) {
                $user->google_id = $googleUser['sub'];
                $user->avatar = $googleUser['picture'] ?? $user->avatar;
                if (!$user->email_verified_at) {
                    $user->email_verified_at = now();
                }
                $user->save();
            }
        } else {
            $user = User::create([
                'name' => $googleUser['name'] ?? 'Unknown',
                'email' => $googleUser['email'],
                'google_id' => $googleUser['sub'],
                'avatar' => $googleUser['picture'] ?? null,
                'password' => Hash::make(Str::random(24)),
                'email_verified_at' => now(),
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'message' => 'Google login successful',
            'token' => $token,
            'user' => $user,
        ]);

    } catch (\Exception $e) {
        Log::error('Google Token Login Error', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return $this->error(['message' => 'Google authentication failed', 'error' => $e->getMessage()], 500);
    }
}

    public function emailVerify(Request $request, $id, $hash)
    {
        Log::info('Verifikasi email dipanggil', ['id' => $id, 'hash' => $hash]);
        $user = User::find($id);

        if (!$user) {
            Log::warning('User tidak ditemukan saat verifikasi email', ['id' => $id]);
            if ($request->expectsJson()) {
                return response()->json(['message' => 'User tidak ditemukan.'], 404);
            } else {
                return response('<h2>User tidak ditemukan.</h2>', 404);
            }
        }

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            Log::warning('Hash verifikasi tidak valid', ['id' => $id, 'hash' => $hash]);
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Link verifikasi tidak valid.'], 400);
            } else {
                return response('<h2>Link verifikasi tidak valid.</h2>', 400);
            }
        }

        if ($user->hasVerifiedEmail()) {
            Log::info('Email sudah diverifikasi', ['id' => $id]);
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Email sudah diverifikasi.'], 200);
            } else {
                return response('<h2>Email sudah diverifikasi.</h2>', 200);
            }
        }

        $user->markEmailAsVerified();
        Log::info('Email berhasil diverifikasi', ['id' => $id]);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Email berhasil diverifikasi!']);
        } else {
            return response('<h2>Email berhasil diverifikasi!</h2>', 200);
        }
    }

    public function resendEmailVerification(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->error(['message' => 'Email tidak terdaftar.'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->success(['message' => 'Email sudah diverifikasi.'], 200);
        }

        $user->notify(new VerifyApiEmail());

        return $this->success(['message' => 'Link verifikasi baru telah dikirim ke email Anda.']);
    }
}
