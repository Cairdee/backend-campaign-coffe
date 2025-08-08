<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Http\Traits\ResponseApi;

class ForgotPasswordController extends Controller
{
    use ResponseApi;

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return $this->success(['message' => 'Link reset password telah dikirim ke email Anda.']);
        } else {
            return $this->error(['message' => 'Email tidak terdaftar atau gagal mengirim email.'], 404);
        }
    }
}
