@extends('layouts.app')

@section('content')
<div class="main-content">
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12">
            @if ($errors->any())
                <div class="bg-danger/10 border border-danger/10 alert text-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <div class="box">
                <div class="box-header flex items-start justify-between gap-3">
                    <div>
                        <h5 class="box-title">Data Plan Import</h5>
                        <p class="mt-1 text-xs text-gray-500">Create or update data plans from any provider catalogue, with a preview before anything is saved.</p>
                    </div>
                    <a href="{{ route('admin.product_plans.index2') }}" class="ti-btn ti-btn-light ti-btn-sm">Back to plans</a>
                </div>
                <div class="box-body space-y-4">
                    <form method="POST" action="{{ route('admin.product_plans.airtel_sme_import.preview') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                            <div>
                                <label class="text-xs font-semibold text-gray-600">Product plan category</label>
                                <select name="category_id" class="ti-form-select text-xs" required>
                                    <option value="">Select category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ $categoryId === $category->id ? 'selected' : '' }}>
                                            {{ $category->product_plan_category_name }} — {{ $category->network?->network_name ?? 'No network' }} / {{ $category->product?->product_name ?? 'No product' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600">Automation/source</label>
                                <select name="automation_id" class="ti-form-select text-xs" required>
                                    <option value="">Select automation</option>
                                    @foreach($automations as $automation)
                                        <option value="{{ $automation->id }}" {{ $automationId === $automation->id ? 'selected' : '' }}>{{ $automation->automation_name }}{{ $automation->domain_url ? ' — '.$automation->domain_url : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600">Default profit (₦)</label>
                                <input type="number" name="default_profit" min="0" max="99999999" step="0.01" value="{{ old('default_profit', $result['default_profit'] ?? 40) }}" class="ti-form-input text-xs" required>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600">Default validity (days)</label>
                                <input type="number" name="default_validity_days" min="1" max="3650" value="{{ old('default_validity_days', $result['default_validity_days'] ?? 30) }}" class="ti-form-input text-xs" required>
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-xs font-semibold text-gray-600">Plans to import</label>
                                <span class="text-xs text-gray-500">One per line: <strong>Name | Size | Plan ID | Cost price</strong></span>
                            </div>
                            <textarea name="plan_input" rows="9" class="ti-form-input font-mono text-xs" required placeholder="1GB Monthly | 1GB | 123 | 450">{{ old('plan_input', $planInput) }}</textarea>
                            <p class="mt-1 text-xs text-gray-500">Size accepts MB or GB. Separate columns with a pipe (|); comma-separated rows are also accepted.</p>
                        </div>

                        <button class="ti-btn ti-btn-primary" type="submit">Preview Import</button>
                    </form>

                    @foreach(($result['errors'] ?? []) as $error)<div class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700">{{ $error }}</div>@endforeach

                    @if(!empty($result['dependencies']['category']))
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800">
                            Target: {{ $result['dependencies']['network'] ?? 'No network' }} / {{ $result['dependencies']['product'] ?? 'No product' }} / {{ $result['dependencies']['category'] }}.<br>
                            Source: {{ $result['dependencies']['automation'] }}. Every selling price is recalculated as <strong>cost + profit</strong>.
                        </div>
                    @endif

                    @if(!empty($result['rows']))
                        <div class="overflow-x-auto border rounded-lg">
                            <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full text-xs">
                                <thead><tr><th>Plan ID</th><th>Plan name</th><th>Size (MB)</th><th>Validity</th><th>Cost</th><th>Profit</th><th>Selling price</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach($result['rows'] as $index => $row)
                                        <tr>
                                            <td><input form="data-plan-apply-form" type="text" name="rows[{{ $index }}][provider_plan_id]" value="{{ $row['provider_plan_id'] }}" class="ti-form-input py-1 text-xs min-w-[95px]" required></td>
                                            <td><input form="data-plan-apply-form" type="text" name="rows[{{ $index }}][name]" value="{{ $row['name'] }}" class="ti-form-input py-1 text-xs min-w-[210px]" required></td>
                                            <td><input form="data-plan-apply-form" type="number" name="rows[{{ $index }}][size_mb]" min="1" value="{{ $row['size_mb'] }}" class="ti-form-input py-1 text-xs min-w-[100px]" required></td>
                                            <td><input form="data-plan-apply-form" type="number" name="rows[{{ $index }}][validity_days]" min="1" max="3650" value="{{ $row['validity_days'] }}" class="ti-form-input py-1 text-xs min-w-[85px]" required></td>
                                            <td><input form="data-plan-apply-form" type="number" name="rows[{{ $index }}][cost_price]" min="0" step="0.01" value="{{ number_format($row['cost_price'], 2, '.', '') }}" class="ti-form-input py-1 text-xs min-w-[100px] plan-cost" data-row="{{ $index }}" required></td>
                                            <td><input form="data-plan-apply-form" type="number" name="rows[{{ $index }}][profit]" min="0" step="0.01" value="{{ number_format($row['profit'], 2, '.', '') }}" class="ti-form-input py-1 text-xs min-w-[100px] plan-profit" data-row="{{ $index }}" required></td>
                                            <td class="font-semibold"><span id="plan-selling-{{ $index }}">₦{{ number_format($row['selling_price'], 2) }}</span></td>
                                            <td>{{ str_replace('_', ' ', ucfirst($row['status'])) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($categoryId && $automationId && empty($result['errors']))
                            <form id="data-plan-apply-form" method="POST" action="{{ route('admin.product_plans.airtel_sme_import.apply') }}" class="space-y-3">
                                @csrf
                                <input type="hidden" name="category_id" value="{{ $categoryId }}">
                                <input type="hidden" name="automation_id" value="{{ $automationId }}">
                                <input type="hidden" name="default_validity_days" value="{{ $result['default_validity_days'] }}">
                                <input type="hidden" name="default_profit" value="{{ $result['default_profit'] }}">
                                <textarea class="hidden" name="plan_input">{{ $planInput }}</textarea>
                                <label class="flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="update_existing" value="1" checked> Update existing plans with the same category, automation, and provider plan ID.</label>
                                <button type="submit" class="ti-btn ti-btn-success">Create / Update Plans</button>
                            </form>
                        @endif
                    @endif

                    @if($mode === 'apply')
                        <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">Created {{ $result['summary']['created'] ?? 0 }}, updated {{ $result['summary']['updated'] ?? 0 }}, skipped {{ $result['summary']['skipped'] ?? 0 }} plan(s).</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function updateSellingPrice(index) {
        const cost = document.querySelector('.plan-cost[data-row="' + index + '"]');
        const profit = document.querySelector('.plan-profit[data-row="' + index + '"]');
        const output = document.getElementById('plan-selling-' + index);
        if (!cost || !profit || !output) return;
        const price = (parseFloat(cost.value) || 0) + (parseFloat(profit.value) || 0);
        output.textContent = '₦' + price.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    document.querySelectorAll('.plan-cost, .plan-profit').forEach(function (input) {
        input.addEventListener('input', function () { updateSellingPrice(input.dataset.row); });
    });
});
</script>
@endsection
