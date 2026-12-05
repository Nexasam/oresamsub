<?php

namespace App\Services\Automation;

use App\Models\Automation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GladTidingsTokenService
{
    public const LOGIN_URL = 'https://gladtidingsdata.com/rest-auth/login/';

    /** @return array{status: string, changed: bool, message: string} */
    public function refresh(Automation $automation): array
    {
        if ($automation->slug !== 'gladtidings') {
            return ['status' => 'skipped', 'changed' => false, 'message' => 'Not a GladTidings automation.'];
        }

        if (blank($automation->glad_username) || blank($automation->glad_password)) {
            return ['status' => 'failed', 'changed' => false, 'message' => 'GladTidings username or password is not configured.'];
        }

        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(30)
            ->post(self::LOGIN_URL, [
                'username' => $automation->glad_username,
                'password' => $automation->glad_password,
            ]);

        $key = trim((string) $response->json('key'));
        if (! $response->successful() || $key === '') {
            return [
                'status' => 'failed',
                'changed' => false,
                'message' => 'GladTidings login failed or returned no token (HTTP '.$response->status().').',
            ];
        }

        if (hash_equals((string) $automation->api_public_key, $key)) {
            return ['status' => 'unchanged', 'changed' => false, 'message' => 'GladTidings token is unchanged.'];
        }

        $automation->update(['api_public_key' => $key]);

        return ['status' => 'updated', 'changed' => true, 'message' => 'GladTidings token updated ('.Str::mask($key, '*', 3, max(0, strlen($key) - 6)).').'];
    }
}
