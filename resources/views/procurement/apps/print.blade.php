<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print APP — {{ $app->app_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; background: #fff; color: #111; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="{{ route('apps.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Back to APP Consolidation</a>
        <button onclick="window.print()" class="btn btn-sm btn-success">Print / Save as PDF</button>
    </div>

    <div class="text-center border-bottom pb-3 mb-3">
        <div class="small text-uppercase">Republic of the Philippines</div>
        <h5 class="fw-bold mb-0">CARLOS HILADO MEMORIAL STATE UNIVERSITY</h5>
        <div class="fw-bold mt-2">ANNUAL PROCUREMENT PLAN (APP) — FY {{ $app->fiscal_year }} ({{ strtoupper($app->app_type) }})</div>
    </div>

    <div class="row mb-3 small">
        <div class="col-6"><strong>APP No.:</strong> {{ $app->app_no }}</div>
        <div class="col-6 text-end"><strong>Status:</strong> {{ strtoupper($app->status) }}</div>
        <div class="col-6"><strong>Linked Office PPMP Items:</strong> {{ $app->links->count() }} (Duplicate-Free)</div>
        <div class="col-6 text-end"><strong>Total Approved Budget:</strong> &#8369;{{ number_format((float) $app->total_estimated_budget, 2) }}</div>
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Item Code</th>
                <th>Procurement Program / Standardized Item</th>
                <th>Unit</th>
                <th class="text-center">Consolidated Qty</th>
                <th class="text-center">Q1</th>
                <th class="text-center">Q2</th>
                <th class="text-center">Q3</th>
                <th class="text-center">Q4</th>
                <th>Mode of Procurement</th>
                <th class="text-end">Est. Unit Cost</th>
                <th class="text-end">Total Estimated Budget</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($app->items as $item)
                @php $q = $item->quarterlyTotals(); @endphp
                <tr>
                    <td>{{ $item->catalogItem?->item_code ?? '—' }}</td>
                    <td>{{ $item->item_description }}</td>
                    <td>{{ $item->unit_of_measure }}</td>
                    <td class="text-center fw-semibold">{{ $item->total_quantity }}</td>
                    <td class="text-center">{{ $q['q1'] }}</td>
                    <td class="text-center">{{ $q['q2'] }}</td>
                    <td class="text-center">{{ $q['q3'] }}</td>
                    <td class="text-center">{{ $q['q4'] }}</td>
                    <td>{{ $item->procurement_mode ?? 'Competitive Bidding / SVP' }}</td>
                    <td class="text-end">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                    <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->total_estimated_budget, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold">
                <td colspan="10" class="text-end">CONSOLIDATED APP GRAND TOTAL</td>
                <td class="text-end">&#8369;{{ number_format((float) $app->total_estimated_budget, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="row mt-5 pt-3 text-center small">
        <div class="col-6">
            <div>Consolidated by:</div>
            <div class="fw-bold mt-4 text-decoration-underline">{{ $app->consolidatedBy?->name }}</div>
            <div class="text-muted">Procurement Unit / BAC Secretariat</div>
        </div>
        <div class="col-6">
            <div>Approved by:</div>
            <div class="fw-bold mt-4 text-decoration-underline">{{ $app->approvedBy?->name ?? '___________________________' }}</div>
            <div class="text-muted">Head of Procuring Entity / Approving Authority</div>
        </div>
    </div>
</body>
</html>
