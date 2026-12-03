<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Automation;
use App\Services\ProductPlans\AirtelSmePlanImportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AirtelSmePlanImportController extends Controller
{
    public function index(Request $request, AirtelSmePlanImportService $importer): View
    {
        $automationId = $request->string('automation_id')->toString() ?: null;

        return $this->render($importer->preview($automationId), $automationId, 'preview');
    }

    public function preview(Request $request, AirtelSmePlanImportService $importer): View
    {
        $payload = $this->validatedPayload($request);
        $automationId = $payload['automation_id'];

        return $this->render(
            $importer->preview($automationId, $payload['default_validity_days'], $payload['validity_overrides']),
            $automationId,
            'preview'
        );
    }

    public function apply(Request $request, AirtelSmePlanImportService $importer): View
    {
        $payload = $this->validatedPayload($request);
        $automationId = $payload['automation_id'];
        $result = $importer->execute(
            $automationId,
            $request->boolean('update_existing', true),
            $payload['default_validity_days'],
            $payload['validity_overrides']
        );

        return $this->render($result, $automationId, 'apply');
    }

    /** @return array{automation_id: string, default_validity_days: int, validity_overrides: array<string, int>} */
    private function validatedPayload(Request $request): array
    {
        $validated = $request->validate([
            'automation_id' => ['required', 'string', 'exists:automations,id'],
            'default_validity_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'rows' => ['nullable', 'array'],
            'rows.*.provider_plan_id' => ['required_with:rows', 'string', 'max:50'],
            'rows.*.validity_days' => ['required_with:rows', 'integer', 'min:1', 'max:3650'],
            'update_existing' => ['nullable', 'boolean'],
        ]);

        $validityOverrides = collect($validated['rows'] ?? [])
            ->mapWithKeys(fn (array $row): array => [
                (string) $row['provider_plan_id'] => (int) $row['validity_days'],
            ])
            ->all();

        return [
            'automation_id' => (string) $validated['automation_id'],
            'default_validity_days' => (int) ($validated['default_validity_days'] ?? 30),
            'validity_overrides' => $validityOverrides,
        ];
    }

    private function render(array $result, ?string $automationId, string $mode): View
    {
        return view('admin.product_plans.airtel-sme-import', [
            'result' => $result,
            'automationId' => $automationId,
            'mode' => $mode,
            'automations' => Automation::query()->orderBy('automation_name')->get(),
        ]);
    }
}
