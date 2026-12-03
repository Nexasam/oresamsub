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
        $automationId = $this->automationId($request);

        return $this->render($importer->preview($automationId), $automationId, 'preview');
    }

    public function apply(Request $request, AirtelSmePlanImportService $importer): View
    {
        $automationId = $this->automationId($request);
        $result = $importer->execute($automationId, $request->boolean('update_existing', true));

        return $this->render($result, $automationId, 'apply');
    }

    private function automationId(Request $request): string
    {
        return (string) $request->validate([
            'automation_id' => ['required', 'string', 'exists:automations,id'],
            'update_existing' => ['nullable', 'boolean'],
        ])['automation_id'];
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
