<?php

namespace App\Models;

use App\Models\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Automation extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected $hidden = [
        // 'created_at',
        // 'updated_at',
        'api_secret_key',
        'api_public_key',
        'api_password',
    ];

    protected $casts = [
        'glad_password' => 'encrypted',
        'network_plans' => 'array',
        'request_params' => 'array',
        'request_headers' => 'array',
        'success_condition' => 'array',
    ];

    public function walletFunding()
    {
        return $this->hasOne(AutomationWalletFunding::class);
    }
}
