<?php

use App\Models\Automation;
use App\Services\Automation\GladTidingsTokenService;
use Illuminate\Support\Facades\Http;

function gladAutomation(array $overrides = []): Automation
{
    return Automation::create(array_merge([
        'automation_name' => 'GladTidings',
        'slug' => 'gladtidings',
        'api_public_key' => 'old-token',
        'glad_username' => 'user@example.com',
        'glad_password' => 'secret',
    ], $overrides));
}

it('leaves the GladTidings token unchanged when login returns the same key', function () {
    $automation = gladAutomation();
    Http::fake([GladTidingsTokenService::LOGIN_URL => Http::response(['key' => 'old-token'], 200)]);

    $result = app(GladTidingsTokenService::class)->refresh($automation);

    expect($result['status'])->toBe('unchanged')
        ->and($automation->fresh()->api_public_key)->toBe('old-token');
});

it('updates only GladTidings when login returns a different key', function () {
    $automation = gladAutomation();
    Http::fake([GladTidingsTokenService::LOGIN_URL => Http::response(['key' => 'new-token'], 200)]);

    $result = app(GladTidingsTokenService::class)->refresh($automation);

    expect($result['status'])->toBe('updated')
        ->and($automation->fresh()->api_public_key)->toBe('new-token');
});

it('does not overwrite the stored token on a failed GladTidings login', function () {
    $automation = gladAutomation();
    Http::fake([GladTidingsTokenService::LOGIN_URL => Http::response(['detail' => 'invalid'], 401)]);

    $result = app(GladTidingsTokenService::class)->refresh($automation);

    expect($result['status'])->toBe('failed')
        ->and($automation->fresh()->api_public_key)->toBe('old-token');
});

it('refuses to refresh any provider other than GladTidings', function () {
    $automation = gladAutomation(['slug' => 'other-provider']);
    Http::fake();

    $result = app(GladTidingsTokenService::class)->refresh($automation);

    expect($result['status'])->toBe('skipped');
    Http::assertNothingSent();
});
