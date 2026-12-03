<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Automation;
use App\Models\ProductPlanCategory;
use App\Services\ProductPlans\AirtelSmePlanImportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AirtelSmePlanImportController extends Controller
{
    public function index(Request $request, AirtelSmePlanImportService $importer): View
    {
        $categoryId = $request->string('category_id')->toString() ?: null;
        $automationId = $request->string('automation_id')->toString() ?: null;
        $planInput = AirtelSmePlanImportService::EXAMPLE_PLANS;

        return $this->render(
            $importer->preview($categoryId, $automationId, $planInput),
            compact('categoryId', 'automationId', 'planInput') + ['mode' => 'preview']
        );
    }

    public function preview(Request $request, AirtelSmePlanImportService $importer): View
    {
        $payload = $request->validate([
            'category_id' => ['required', 'string', 'exists:product_plan_categories,id'],
            'automation_id' => ['required', 'string', 'exists:automations,id'],
            'default_validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'default_profit' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'plan_input' => ['required', 'string', 'max:100000'],
        ]);

        $result = $importer->preview(
            $payload['category_id'],
            $payload['automation_id'],
            $payload['plan_input'],
            (int) $payload['default_validity_days'],
            (float) $payload['default_profit']
        );

        return $this->render($result, [
            'categoryId' => $payload['category_id'],
            'automationId' => $payload['automation_id'],
            'planInput' => $payload['plan_input'],
            'mode' => 'preview',
        ]);
    }

    public function apply(Request $request, AirtelSmePlanImportService $importer): View
    {
        $payload = $request->validate([
            'category_id' => ['required', 'string', 'exists:product_plan_categories,id'],
            'automation_id' => ['required', 'string', 'exists:automations,id'],
            'default_validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'default_profit' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'plan_input' => ['nullable', 'string', 'max:100000'],
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
            'rows.*.provider_plan_id' => ['required', 'string', 'max:100', 'distinct'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.size_mb' => ['required', 'integer', 'min:1', 'max:999999999'],
            'rows.*.validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'rows.*.cost_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'rows.*.profit' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'update_existing' => ['nullable', 'boolean'],
        ]);

        $result = $importer->execute(
            $payload['category_id'],
            $payload['automation_id'],
            $payload['rows'],
            $request->boolean('update_existing'),
            (int) $payload['default_validity_days'],
            (float) $payload['default_profit']
        );

        return $this->render($result, [
            'categoryId' => $payload['category_id'],
            'automationId' => $payload['automation_id'],
            'planInput' => $payload['plan_input'] ?? '',
            'mode' => 'apply',
        ]);
    }

    /** @param array<string, mixed> $state */
    private function render(array $result, array $state): View
    {
        return view('admin.product_plans.airtel-sme-import', array_merge($state, [
            'result' => $result,
            'automations' => Automation::query()->orderBy('automation_name')->get(),
            'categories' => ProductPlanCategory::query()
                ->with(['network', 'product'])
                ->whereHas('product', function ($query): void {
                    $query->whereRaw('LOWER(slug) = ?', ['data'])
                        ->orWhereRaw('LOWER(product_name) = ?', ['data']);
                })
                ->orderBy('product_plan_category_name')
                ->get(),
        ]));
    }
}
