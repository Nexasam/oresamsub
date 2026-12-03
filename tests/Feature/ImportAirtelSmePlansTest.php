<?php

use App\Models\Automation;
use App\Models\AutomationProductPlan;
use App\Models\Network;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductPlanCategory;
use App\Services\ProductPlans\AirtelSmePlanImportService;

function airtelSmeEntities(): Automation
{
    Network::create(['network_name' => 'AIRTEL', 'api_id' => 3, 'visibility' => '1']);
    Product::create(['slug' => 'data', 'product_name' => 'Data', 'visibility' => '1', 'active_status' => '1']);

    return Automation::create([
        'automation_name' => 'ROSSYTECH AUTOMATION',
        'slug' => 'rossytech',
        'domain_url' => 'https://rossytechs.com',
        'activation_status' => '1',
    ]);
}

it('previews the fixed Airtel SME catalogue with a flat forty naira profit', function () {
    $automation = airtelSmeEntities();
    $result = app(AirtelSmePlanImportService::class)->preview($automation->id);

    expect($result['errors'])->toBe([])
        ->and($result['summary']['total'])->toBe(7)
        ->and($result['rows'][0]['provider_plan_id'])->toBe('242')
        ->and($result['rows'][0]['cost_price'])->toBe(55.0)
        ->and($result['rows'][0]['selling_price'])->toBe(95.0)
        ->and($result['rows'][6]['provider_plan_id'])->toBe('239')
        ->and($result['rows'][6]['selling_price'])->toBe(4540.0)
        ->and(ProductPlan::query()->count())->toBe(0);
});

it('imports and idempotently updates Rossytech Airtel SME plans', function () {
    $automation = airtelSmeEntities();
    $service = app(AirtelSmePlanImportService::class);

    $first = $service->execute($automation->id);

    expect($first['summary']['created'])->toBe(7)
        ->and(ProductPlanCategory::query()->where('product_plan_category_name', 'Airtel SME')->exists())->toBeTrue()
        ->and(ProductPlan::query()->count())->toBe(7)
        ->and(AutomationProductPlan::query()->count())->toBe(7);

    $oneGb = ProductPlan::query()->where('automation_product_plan_id', '236')->firstOrFail();

    expect($oneGb->product_plan_name)->toBe('1GB AIRTEL SME (30 DAYS)')
        ->and((float) $oneGb->cost_price)->toBe(450.0)
        ->and((float) $oneGb->default_selling_price)->toBe(490.0)
        ->and((float) $oneGb->user_level_1_selling_price)->toBe(490.0)
        ->and((float) $oneGb->user_level_7_selling_price)->toBe(490.0)
        ->and(AutomationProductPlan::query()
            ->where('product_plan_id', $oneGb->id)
            ->where('automation_id', $automation->id)
            ->where('provider_plan_id', '236')
            ->where('cost_price', 450)
            ->exists())->toBeTrue();

    $oneGb->update(['cost_price' => '999', 'default_selling_price' => '999']);
    $second = $service->execute($automation->id);

    expect($second['summary']['created'])->toBe(0)
        ->and($second['summary']['updated'])->toBe(7)
        ->and(ProductPlan::query()->count())->toBe(7)
        ->and((float) $oneGb->fresh()->cost_price)->toBe(450.0)
        ->and((float) $oneGb->fresh()->default_selling_price)->toBe(490.0);
});

it('supports a default validity and per-plan validity overrides', function () {
    $automation = airtelSmeEntities();
    $service = app(AirtelSmePlanImportService::class);

    $preview = $service->preview($automation->id, 7, ['236' => 14]);

    expect($preview['rows'][0]['validity_days'])->toBe(7)
        ->and($preview['rows'][3]['provider_plan_id'])->toBe('236')
        ->and($preview['rows'][3]['validity_days'])->toBe(14)
        ->and($preview['rows'][3]['name'])->toBe('1GB AIRTEL SME (14 DAYS)');

    $service->execute($automation->id, true, 7, ['236' => 14]);

    expect((int) ProductPlan::query()->where('automation_product_plan_id', '242')->value('validity_in_days'))->toBe(7)
        ->and((int) ProductPlan::query()->where('automation_product_plan_id', '236')->value('validity_in_days'))->toBe(14);
});

it('supports per-plan cost and profit overrides and derives selling prices', function () {
    $automation = airtelSmeEntities();
    $service = app(AirtelSmePlanImportService::class);

    $preview = $service->preview($automation->id, 30, [], ['236' => 475], ['236' => 65]);
    $oneGbPreview = collect($preview['rows'])->firstWhere('provider_plan_id', '236');

    expect($oneGbPreview['cost_price'])->toBe(475.0)
        ->and($oneGbPreview['profit'])->toBe(65.0)
        ->and($oneGbPreview['selling_price'])->toBe(540.0);

    $service->execute($automation->id, true, 30, [], ['236' => 475], ['236' => 65]);
    $oneGb = ProductPlan::query()->where('automation_product_plan_id', '236')->firstOrFail();

    expect((float) $oneGb->cost_price)->toBe(475.0)
        ->and((float) $oneGb->default_selling_price)->toBe(540.0)
        ->and((float) $oneGb->user_level_1_selling_price)->toBe(540.0)
        ->and((float) $oneGb->user_level_7_selling_price)->toBe(540.0)
        ->and((float) AutomationProductPlan::query()
            ->where('product_plan_id', $oneGb->id)
            ->where('automation_id', $automation->id)
            ->value('cost_price'))->toBe(475.0);
});
