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
                        <h5 class="box-title">Airtel SME Plan Import</h5>
                        <p class="mt-1 text-xs text-gray-500">Import the fixed Rossytech Airtel SME catalogue with a flat ₦40 profit on every plan and customer level.</p>
                    </div>
                    <a href="{{ route('admin.product_plans.index2') }}" class="ti-btn ti-btn-light ti-btn-sm">Back to plans</a>
                </div>
                <div class="box-body space-y-4">
                    <form method="POST" action="{{ route('admin.product_plans.airtel_sme_import.preview') }}" class="grid grid-cols-1 md:grid-cols-[1fr_180px_auto] md:items-end gap-3">
                        @csrf
                        <div class="flex-1">
                            <label class="text-xs font-semibold text-gray-600">Rossytech automation/source</label>
                            <select name="automation_id" class="ti-form-select text-xs" required>
                                <option value="">Select automation</option>
                                @foreach($automations as $automation)
                                    <option value="{{ $automation->id }}" {{ $automationId === $automation->id ? 'selected' : '' }}>{{ $automation->automation_name }}{{ $automation->domain_url ? ' — '.$automation->domain_url : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600">Default validity (days)</label>
                            <input type="number" name="default_validity_days" min="1" max="3650" value="{{ old('default_validity_days', $result['default_validity_days'] ?? 30) }}" class="ti-form-input text-xs" required>
                        </div>
                        <button class="ti-btn ti-btn-primary" type="submit">Preview Import</button>
                    </form>

                    @foreach(($result['errors'] ?? []) as $error)<div class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700">{{ $error }}</div>@endforeach
                    @foreach(($result['warnings'] ?? []) as $warning)<div class="rounded-lg border border-yellow-200 bg-yellow-50 p-3 text-xs text-yellow-700">{{ $warning }}</div>@endforeach

                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800">
                        Target: {{ $result['dependencies']['network'] ?? 'Airtel' }} / {{ $result['dependencies']['product'] ?? 'Data' }} / {{ $result['dependencies']['category'] ?? 'Airtel SME' }}.<br>
                        Cost is the supplied Rossytech cost. Selling price for levels 1–7 is always <strong>cost + ₦40</strong>. You can edit each plan's validity below before applying.
                    </div>

                    <div class="overflow-x-auto border rounded-lg">
                        <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full text-xs">
                            <thead><tr><th>Plan ID</th><th>Plan</th><th>Size</th><th>Validity</th><th>Cost</th><th>Flat profit</th><th>Selling price</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach(($result['rows'] ?? []) as $row)
                                    <tr>
                                        <td><code>{{ $row['provider_plan_id'] }}</code></td>
                                        <td>{{ $row['name'] }}</td>
                                        <td>{{ number_format($row['size_mb']) }} MB</td>
                                        <td>{{ $row['validity_days'] }} days</td>
                                        <td>₦{{ number_format($row['cost_price'], 2) }}</td>
                                        <td class="text-green-600">₦{{ number_format($row['profit'], 2) }}</td>
                                        <td class="font-semibold">₦{{ number_format($row['selling_price'], 2) }}</td>
                                        <td>{{ str_replace('_', ' ', ucfirst($row['status'])) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($automationId && empty($result['errors']))
                        <form method="POST" action="{{ route('admin.product_plans.airtel_sme_import.apply') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="automation_id" value="{{ $automationId }}">
                            <input type="hidden" name="default_validity_days" value="{{ $result['default_validity_days'] ?? 30 }}">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 rounded-lg border p-3">
                                @foreach(($result['rows'] ?? []) as $index => $row)
                                    <div>
                                        <input type="hidden" name="rows[{{ $index }}][provider_plan_id]" value="{{ $row['provider_plan_id'] }}">
                                        <label class="text-[11px] font-semibold text-gray-600">{{ $row['name'] }} validity</label>
                                        <div class="flex items-center gap-2">
                                            <input type="number" name="rows[{{ $index }}][validity_days]" min="1" max="3650" value="{{ $row['validity_days'] }}" class="ti-form-input text-xs" required>
                                            <span class="text-xs text-gray-500">days</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <label class="flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="update_existing" value="1" checked> Update existing matching Rossytech plans and prices.</label>
                            <button type="submit" class="ti-btn ti-btn-success">Apply Airtel SME Import</button>
                        </form>
                    @endif

                    @if($mode === 'apply')
                        <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">Created {{ $result['summary']['created'] ?? 0 }}, updated {{ $result['summary']['updated'] ?? 0 }}, skipped {{ $result['summary']['skipped'] ?? 0 }} plan(s).</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
