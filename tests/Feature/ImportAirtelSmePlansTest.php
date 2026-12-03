<?php

use App\Models\Automation;
use App\Models\AutomationProductPlan;
use App\Models\Network;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductPlanCategory;
use App\Services\ProductPlans\AirtelSmePlanImportService;

function dataPlanImportEntities(): array
{
    $network = Network::create(['network_name' => 'AIRTEL', 'api_id' => 3, 'visibility' => '1']);
    $product = Product::create(['slug' => 'data', 'product_name' => 'Data', 'visibility' => '1', 'active_status' => '1']);
    $automation = Automation::create([
        'automation_name' => 'ROSSYTECH AUTOMATION',
        'slug' => 'rossytech',
        'domain_url' => 'https://rossytechs.com',
        'activation_status' => '1',
    ]);
    $category = ProductPlanCategory::create([
        'product_plan_category_name' => 'Airtel SME',
        'automation_id' => $automation->id,
        'product_id' => $product->id,
        'network_id' => $network->id,
        'visibility' => '1',
        'is_hot_sales' => '0',
    ]);

    return compact('automation', 'category');
}

it('parses a provider catalogue and applies default pricing values', function () {
    ['automation' => $automation, 'category' => $category] = dataPlanImportEntities();
    $input = "Daily Mini | 100MB | MINI-1 | ₦55\nMonthly Bundle | 1.5GB | MONTH-15 | 1,000";

    $result = app(AirtelSmePlanImportService::class)
        ->preview($category->id, $automation->id, $input, 30, 40);

    expect($result['errors'])->toBe([])
        ->and($result['summary']['total'])->toBe(2)
        ->and($result['rows'][0]['name'])->toBe('Daily Mini')
        ->and($result['rows'][0]['size_mb'])->toBe(100)
        ->and($result['rows'][0]['selling_price'])->toBe(95.0)
        ->and($result['rows'][1]['size_mb'])->toBe(1500)
        ->and($result['rows'][1]['cost_price'])->toBe(1000.0)
        ->and(ProductPlan::query()->count())->toBe(0);
});

it('reports malformed and duplicate input rows without writing plans', function () {
    ['automation' => $automation, 'category' => $category] = dataPlanImportEntities();
    $input = "Broken row\nPlan One | 1GB | SAME | 500\nPlan Two | 2GB | SAME | 900";

    $result = app(AirtelSmePlanImportService::class)
        ->preview($category->id, $automation->id, $input);

    expect($result['errors'])->toHaveCount(2)
        ->and($result['errors'][0])->toContain('Line 1')
        ->and($result['errors'][1])->toContain('duplicate provider plan ID')
        ->and(ProductPlan::query()->count())->toBe(0);
});

it('imports inline-adjusted plans and updates the automation mapping', function () {
    ['automation' => $automation, 'category' => $category] = dataPlanImportEntities();
    $rows = [[
        'provider_plan_id' => '236',
        'name' => 'Custom 1GB SME',
        'size_mb' => 1024,
        'cost_price' => 475,
        'validity_days' => 14,
        'profit' => 65,
    ]];

    $result = app(AirtelSmePlanImportService::class)
        ->execute($category->id, $automation->id, $rows);
    $plan = ProductPlan::query()->firstOrFail();

    expect($result['summary']['created'])->toBe(1)
        ->and($plan->product_plan_name)->toBe('Custom 1GB SME')
        ->and((int) $plan->data_size_in_mb)->toBe(1024)
        ->and((int) $plan->validity_in_days)->toBe(14)
        ->and((float) $plan->cost_price)->toBe(475.0)
        ->and((float) $plan->default_selling_price)->toBe(540.0)
        ->and((float) $plan->user_level_1_selling_price)->toBe(540.0)
        ->and((float) $plan->user_level_7_selling_price)->toBe(540.0)
        ->and(AutomationProductPlan::query()
            ->where('product_plan_id', $plan->id)
            ->where('automation_id', $automation->id)
            ->where('provider_plan_id', '236')
            ->where('cost_price', 475)
            ->exists())->toBeTrue();
});

it('idempotently updates a matching category automation and provider plan', function () {
    ['automation' => $automation, 'category' => $category] = dataPlanImportEntities();
    $service = app(AirtelSmePlanImportService::class);
    $rows = [[
        'provider_plan_id' => '236', 'name' => '1GB Plan', 'size_mb' => 1000,
        'cost_price' => 450, 'validity_days' => 30, 'profit' => 40,
    ]];

    $first = $service->execute($category->id, $automation->id, $rows);
    $rows[0]['name'] = 'Updated 1GB Plan';
    $rows[0]['cost_price'] = 460;
    $second = $service->execute($category->id, $automation->id, $rows);

    expect($first['summary']['created'])->toBe(1)
        ->and($second['summary']['updated'])->toBe(1)
        ->and(ProductPlan::query()->count())->toBe(1)
        ->and(ProductPlan::query()->value('product_plan_name'))->toBe('Updated 1GB Plan')
        ->and((float) ProductPlan::query()->value('default_selling_price'))->toBe(500.0);
});
