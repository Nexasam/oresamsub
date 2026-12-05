<?php

namespace App\Console\Commands;

use App\Models\Automation;
use App\Services\Automation\GladTidingsTokenService;
use Illuminate\Console\Command;

class RefreshGladTidingsToken extends Command
{
    protected $signature = 'automation:refresh-gladtidings-token';

    protected $description = 'Check and update only the GladTidings automation API token';

    public function handle(GladTidingsTokenService $tokens): int
    {
        $automation = Automation::query()->where('slug', 'gladtidings')->first();
        if (! $automation) {
            $this->components->warn('GladTidings automation was not found.');

            return self::SUCCESS;
        }

        $result = $tokens->refresh($automation);
        if ($result['status'] === 'failed') {
            $this->components->error($result['message']);

            return self::FAILURE;
        }

        $this->components->info($result['message']);

        return self::SUCCESS;
    }
}
