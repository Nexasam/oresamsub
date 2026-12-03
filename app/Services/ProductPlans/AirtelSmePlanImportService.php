<?php

namespace App\Services\ProductPlans;

use App\Models\Automation;
use App\Models\AutomationProductPlan;
use App\Models\Network;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductPlanCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AirtelSmePlanImportService
{
    private const CATEGORY = 'Airtel SME';

    private const PROFIT = 40;

    /** @var array<int, array{provider_plan_id: string, size_mb: int, cost_price: float}> */
    private const PLANS = [
        ['provider_plan_id' => '242', 'size_mb' => 100, 'cost_price' => 55.0],
        ['provider_plan_id' => '277', 'size_mb' => 300, 'cost_price' => 130.0],
        ['provider_plan_id' => '244', 'size_mb' => 500, 'cost_price' => 225.0],
        ['provider_plan_id' => '236', 'size_mb' => 1000, 'cost_price' => 450.0],
        ['provider_plan_id' => '237', 'size_mb' => 2000, 'cost_price' => 900.0],
        ['provider_plan_id' => '238', 'size_mb' => 5000, 'cost_price' => 2250.0],
        ['provider_plan_id' => '239', 'size_mb' => 10000, 'cost_price' => 4500.0],
    ];

    /** @return array<string, mixed> */
    public function preview(
        ?string $automationId = null,
        int $defaultValidityDays = 30,
        array $validityOverrides = [],
        array $costOverrides = [],
        array $profitOverrides = []
    ): array
    {
        return $this->result(
            $automationId,
            false,
            false,
            $defaultValidityDays,
            $validityOverrides,
            $costOverrides,
            $profitOverrides
        );
    }

    /** @return array<string, mixed> */
    public function execute(
        ?string $automationId = null,
        bool $updateExisting = true,
        int $defaultValidityDays = 30,
        array $validityOverrides = [],
        array $costOverrides = [],
        array $profitOverrides = []
    ): array
    {
        return $this->result(
            $automationId,
            true,
            $updateExisting,
            $defaultValidityDays,
            $validityOverrides,
            $costOverrides,
            $profitOverrides
        );
    }

    /** @return array<string, mixed> */
    private function result(
        ?string $automationId,
        bool $execute,
        bool $updateExisting,
        int $defaultValidityDays,
        array $validityOverrides,
        array $costOverrides,
        array $profitOverrides
    ): array
    {
        $defaultValidityDays = max(1, min(3650, $defaultValidityDays));
        $context = $this->context($automationId, $execute);
        $rows = array_map(
            fn (array $plan): array => $this->previewRow(
                $plan,
                $context,
                max(1, min(3650, (int) ($validityOverrides[$plan['provider_plan_id']] ?? $defaultValidityDays))),
                max(0, (float) ($costOverrides[$plan['provider_plan_id']] ?? $plan['cost_price'])),
                max(0, (float) ($profitOverrides[$plan['provider_plan_id']] ?? self::PROFIT))
            ),
            self::PLANS
        );

        if ($execute && empty($context['errors'])) {
            $rows = DB::transaction(function () use ($rows, $context, $updateExisting): array {
                return array_map(
                    fn (array $row): array => $this->persistRow($row, $context['category'], $context['automation'], $updateExisting),
                    $rows
                );
            });
        }

        return [
            'dependencies' => [
                'network' => $context['network']?->network_name,
                'product' => $context['product']?->product_name,
                'category' => $context['category']?->product_plan_category_name ?? self::CATEGORY,
                'automation' => $context['automation']?->automation_name,
            ],
            'errors' => $context['errors'],
            'warnings' => $context['warnings'],
            'rows' => $rows,
            'summary' => $this->summary($rows),
            'profit' => self::PROFIT,
            'default_validity_days' => $defaultValidityDays,
        ];
    }

    /** @return array<string, mixed> */
    private function context(?string $automationId, bool $execute): array
    {
        $network = Network::query()->whereRaw('LOWER(network_name) = ?', ['airtel'])->first();
        $product = Product::query()
            ->whereRaw('LOWER(slug) = ?', ['data'])
            ->orWhereRaw('LOWER(product_name) = ?', ['data'])
            ->first();
        $automation = filled($automationId)
            ? Automation::query()->find($automationId)
            : Automation::query()
                ->where(function ($query): void {
                    $query->whereRaw('LOWER(slug) LIKE ?', ['%rossy%'])
                        ->orWhereRaw('LOWER(automation_name) LIKE ?', ['%rossy%'])
                        ->orWhereRaw('LOWER(domain_url) LIKE ?', ['%rossytechs.com%']);
                })
                ->first();

        $errors = [];
        $warnings = [];

        if (! $network) {
            $errors[] = 'Airtel network was not found.';
        }
        if (! $product) {
            $errors[] = 'Data product was not found.';
        }
        if (! $automation) {
            $errors[] = filled($automationId)
                ? 'The selected Rossytech automation was not found.'
                : 'Rossytech automation was not found. Select it explicitly below.';
        }

        $category = null;
        if ($network && $product) {
            $category = ProductPlanCategory::query()
                ->whereRaw('LOWER(product_plan_category_name) = ?', [Str::lower(self::CATEGORY)])
                ->where('network_id', $network->id)
                ->where('product_id', $product->id)
                ->first();

            if (! $category && $execute && $automation) {
                $category = ProductPlanCategory::create([
                    'product_plan_category_name' => self::CATEGORY,
                    'automation_id' => $automation->id,
                    'product_id' => $product->id,
                    'network_id' => $network->id,
                    'visibility' => '1',
                    'is_hot_sales' => '0',
                ]);
            } elseif (! $category) {
                $warnings[] = "Category '".self::CATEGORY."' will be created when the import is applied.";
            }
        }

        return compact('network', 'product', 'automation', 'category', 'errors', 'warnings');
    }

    /** @param array{provider_plan_id: string, size_mb: int, cost_price: float} $plan */
    private function previewRow(
        array $plan,
        array $context,
        int $validityDays,
        float $costPrice,
        float $profit
    ): array
    {
        $existing = $context['category'] && $context['automation']
            ? $this->matchingPlan($context['category'], $context['automation'], $plan['provider_plan_id'])
            : null;

        return array_merge($plan, [
            'cost_price' => $costPrice,
            'name' => $this->planName($plan['size_mb'], $validityDays),
            'validity_days' => $validityDays,
            'selling_price' => round($costPrice + $profit, 2),
            'profit' => $profit,
            'existing_plan_id' => $existing?->id,
            'status' => $existing ? 'existing' : 'new',
            'reason' => $existing ? 'matching Rossytech provider plan already exists' : '',
        ]);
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
            $priceColumn = "user_level_{$level}_selling_price";
            if (Schema::hasColumn('product_plans', $priceColumn)) {
                $payload[$priceColumn] = $sellingPrice;
            }

            $commissionColumn = "user_level_{$level}_commission";
            if (Schema::hasColumn('product_plans', $commissionColumn)) {
                $payload[$commissionColumn] = '0';
            }
        }

        if (Schema::hasColumn('product_plans', 'network')) {
            $payload['network'] = 'airtel';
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
            })
            ->first();
    }

    private function planName(int $sizeMb, int $validityDays): string
    {
        $size = $sizeMb >= 1000
            ? rtrim(rtrim(number_format($sizeMb / 1000, 2, '.', ''), '0'), '.').'GB'
            : $sizeMb.'MB';

        return "{$size} AIRTEL SME ({$validityDays} ".($validityDays === 1 ? 'DAY' : 'DAYS').')';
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
