<?php

namespace App\Auth\Passwords;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CustomTokenRepository extends DatabaseTokenRepository
{
    /**
     * Create a new token.
     *
     * @return string
     */
    public function createNewToken()
    {
        // Menghasilkan token numerik 6 digit
        $token = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Tambahkan log untuk debugging
        Log::info('Token reset password dibuat: ' . $token);

        return $token;
    }
}
