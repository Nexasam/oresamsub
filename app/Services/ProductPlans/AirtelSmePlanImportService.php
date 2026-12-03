<?php

namespace App\Services\ProductPlans;

use App\Models\Automation;
use App\Models\AutomationProductPlan;
use App\Models\ProductPlan;
use App\Models\ProductPlanCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AirtelSmePlanImportService
{
    public const DEFAULT_PROFIT = 40;

    public const DEFAULT_VALIDITY_DAYS = 30;

    public const EXAMPLE_PLANS = <<<'PLANS'
100MB Airtel SME | 100MB | 242 | 55
300MB Airtel SME | 300MB | 277 | 130
500MB Airtel SME | 500MB | 244 | 225
1GB Airtel SME | 1GB | 236 | 450
2GB Airtel SME | 2GB | 237 | 900
5GB Airtel SME | 5GB | 238 | 2250
10GB Airtel SME | 10GB | 239 | 4500
PLANS;

    /** @return array<string, mixed> */
    public function preview(
        ?string $categoryId,
        ?string $automationId,
        string $planInput,
        int $defaultValidityDays = self::DEFAULT_VALIDITY_DAYS,
        float $defaultProfit = self::DEFAULT_PROFIT
    ): array {
        [$plans, $parseErrors] = $this->parsePlanInput($planInput);

        return $this->result(
            $categoryId,
            $automationId,
            $plans,
            false,
            false,
            $defaultValidityDays,
            $defaultProfit,
            $parseErrors
        );
    }

    /** @param array<int, array<string, mixed>> $rows */
    public function execute(
        string $categoryId,
        string $automationId,
        array $rows,
        bool $updateExisting = true,
        int $defaultValidityDays = self::DEFAULT_VALIDITY_DAYS,
        float $defaultProfit = self::DEFAULT_PROFIT
    ): array {
        $plans = array_map(fn (array $row): array => [
            'provider_plan_id' => trim((string) $row['provider_plan_id']),
            'name' => trim((string) $row['name']),
            'size_mb' => (int) $row['size_mb'],
            'cost_price' => round((float) $row['cost_price'], 2),
            'validity_days' => (int) $row['validity_days'],
            'profit' => round((float) $row['profit'], 2),
        ], $rows);

        return $this->result(
            $categoryId,
            $automationId,
            $plans,
            true,
            $updateExisting,
            $defaultValidityDays,
            $defaultProfit
        );
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, string>} */
    public function parsePlanInput(string $input): array
    {
        $plans = [];
        $errors = [];
        $seenIds = [];
        $lines = preg_split('/\R/', trim($input)) ?: [];

        foreach ($lines as $lineIndex => $line) {
            $lineNumber = $lineIndex + 1;
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = array_map('trim', str_contains($line, '|') ? explode('|', $line) : str_getcsv($line));
            if (count($parts) !== 4) {
                $errors[] = "Line {$lineNumber}: expected Name | Size | Plan ID | Cost price.";

                continue;
            }

            [$name, $size, $providerPlanId, $cost] = $parts;
            $sizeMb = $this->sizeInMb($size);
            $numericCost = str_replace([',', '₦', 'NGN', 'ngn'], '', $cost);

            if ($name === '') {
                $errors[] = "Line {$lineNumber}: plan name is required.";
            } elseif ($sizeMb === null || $sizeMb < 1) {
                $errors[] = "Line {$lineNumber}: size must be a number followed by MB or GB.";
            } elseif ($providerPlanId === '') {
                $errors[] = "Line {$lineNumber}: provider plan ID is required.";
            } elseif (! is_numeric($numericCost) || (float) $numericCost < 0) {
                $errors[] = "Line {$lineNumber}: cost price must be zero or greater.";
            } elseif (isset($seenIds[$providerPlanId])) {
                $errors[] = "Line {$lineNumber}: duplicate provider plan ID {$providerPlanId}.";
            } else {
                $seenIds[$providerPlanId] = true;
                $plans[] = [
                    'name' => $name,
                    'size_mb' => $sizeMb,
                    'provider_plan_id' => $providerPlanId,
                    'cost_price' => round((float) $numericCost, 2),
                ];
            }
        }

        if ($plans === [] && $errors === []) {
            $errors[] = 'Add at least one plan before previewing the import.';
        }

        return [$plans, $errors];
    }

    /** @param array<int, array<string, mixed>> $plans */
    private function result(
        ?string $categoryId,
        ?string $automationId,
        array $plans,
        bool $execute,
        bool $updateExisting,
        int $defaultValidityDays,
        float $defaultProfit,
        array $additionalErrors = []
    ): array {
        $defaultValidityDays = max(1, min(3650, $defaultValidityDays));
        $defaultProfit = max(0, round($defaultProfit, 2));
        $context = $this->context($categoryId, $automationId);
        $context['errors'] = array_merge($context['errors'], $additionalErrors);

        $rows = array_map(function (array $plan) use ($context, $defaultValidityDays, $defaultProfit): array {
            $validity = max(1, min(3650, (int) ($plan['validity_days'] ?? $defaultValidityDays)));
            $profit = max(0, round((float) ($plan['profit'] ?? $defaultProfit), 2));
            $cost = max(0, round((float) $plan['cost_price'], 2));
            $existing = $context['category'] && $context['automation']
                ? $this->matchingPlan($context['category'], $context['automation'], $plan['provider_plan_id'])
                : null;

            return array_merge($plan, [
                'cost_price' => $cost,
                'validity_days' => $validity,
                'profit' => $profit,
                'selling_price' => round($cost + $profit, 2),
                'existing_plan_id' => $existing?->id,
                'status' => $existing ? 'existing' : 'new',
                'reason' => $existing ? 'matching provider plan already exists' : '',
            ]);
        }, $plans);

        if ($execute && $context['errors'] === []) {
            $rows = DB::transaction(fn (): array => array_map(
                fn (array $row): array => $this->persistRow($row, $context['category'], $context['automation'], $updateExisting),
                $rows
            ));
        }

        return [
            'dependencies' => [
                'network' => $context['category']?->network?->network_name,
                'product' => $context['category']?->product?->product_name,
                'category' => $context['category']?->product_plan_category_name,
                'automation' => $context['automation']?->automation_name,
            ],
            'errors' => $context['errors'],
            'warnings' => [],
            'rows' => $rows,
            'summary' => $this->summary($rows),
            'default_profit' => $defaultProfit,
            'default_validity_days' => $defaultValidityDays,
        ];
    }

    /** @return array<string, mixed> */
    private function context(?string $categoryId, ?string $automationId): array
    {
        $category = filled($categoryId)
            ? ProductPlanCategory::query()->with(['network', 'product'])->find($categoryId)
            : null;
        $automation = filled($automationId) ? Automation::query()->find($automationId) : null;
        $errors = [];

        if (filled($categoryId) && ! $category) {
            $errors[] = 'The selected product plan category was not found.';
        }
        if (filled($automationId) && ! $automation) {
            $errors[] = 'The selected automation was not found.';
        }

        return compact('category', 'automation', 'errors');
    }

    private function sizeInMb(string $value): ?int
    {
        $normalized = strtoupper(trim(str_replace(',', '', $value)));
        if (! preg_match('/^(\d+(?:\.\d+)?)\s*(MB|GB)?$/', $normalized, $matches)) {
            return null;
        }

        $size = (float) $matches[1];
        $unit = $matches[2] ?? 'MB';

        return (int) round($unit === 'GB' ? $size * 1000 : $size);
    }

    private function persistRow(array $row, ProductPlanCategory $category, Automation $automation, bool $updateExisting): array
    {
        $existing = $this->matchingPlan($category, $automation, $row['provider_plan_id']);
        if ($existing && ! $updateExisting) {
            return array_merge($row, ['status' => 'skipped_existing', 'reason' => 'existing plan left unchanged']);
        }

        $sellingPrice = number_format((float) $row['selling_price'], 2, '.', '');
        $payload = [
            'product_plan_name' => $row['name'],
            'product_plan_category_id' => $category->id,
            'automation_id' => $automation->id,
            'automation_product_plan_id' => $row['provider_plan_id'],
            'api_id' => null,
            'cost_price' => number_format((float) $row['cost_price'], 2, '.', ''),
            'data_size_in_mb' => (string) $row['size_mb'],
            'validity_in_days' => (string) $row['validity_days'],
            'default_selling_price' => $sellingPrice,
            'visibility' => '1',
            'public_visibility' => '1',
            'active_status' => '1',
        ];

        foreach (range(1, 7) as $level) {
            if (Schema::hasColumn('product_plans', "user_level_{$level}_selling_price")) {
                $payload["user_level_{$level}_selling_price"] = $sellingPrice;
            }
            if (Schema::hasColumn('product_plans', "user_level_{$level}_commission")) {
                $payload["user_level_{$level}_commission"] = '0';
            }
        }

        if (Schema::hasColumn('product_plans', 'network')) {
            $payload['network'] = Str::lower((string) $category->network?->network_name);
        }
        if (Schema::hasColumn('product_plans', 'is_social')) {
            $payload['is_social'] = '0';
        }
        if (Schema::hasColumn('product_plans', 'commission_feature')) {
            $payload['commission_feature'] = '1';
        }

        if ($existing) {
            $existing->update($payload);
            $productPlan = $existing;
            $status = 'updated';
        } else {
            $productPlan = ProductPlan::create($payload);
            $status = 'created';
        }

        AutomationProductPlan::updateOrCreate([
            'product_plan_id' => $productPlan->id,
            'automation_id' => $automation->id,
        ], [
            'priority' => 1,
            'cost_price' => number_format((float) $row['cost_price'], 2, '.', ''),
            'selling_price' => null,
            'provider_plan_id' => $row['provider_plan_id'],
            'is_active' => true,
        ]);

        return array_merge($row, ['status' => $status, 'reason' => '']);
    }

    private function matchingPlan(ProductPlanCategory $category, Automation $automation, string $providerPlanId): ?ProductPlan
    {
        return ProductPlan::query()
            ->where('product_plan_category_id', $category->id)
            ->where(function ($query) use ($automation, $providerPlanId): void {
                $query->where(function ($legacy) use ($automation, $providerPlanId): void {
                    $legacy->where('automation_id', $automation->id)
                        ->where('automation_product_plan_id', $providerPlanId);
                })->orWhereHas('automationProductPlans', function ($providers) use ($automation, $providerPlanId): void {
                    $providers->where('automation_id', $automation->id)
                        ->where('provider_plan_id', $providerPlanId);
                });
            })->first();
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function summary(array $rows): array
    {
        return [
            'total' => count($rows),
            'new' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'new')),
            'existing' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'existing')),
            'created' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'created')),
            'updated' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'updated')),
            'skipped' => count(array_filter($rows, fn (array $row): bool => $row['status'] === 'skipped_existing')),
        ];
    }
}
