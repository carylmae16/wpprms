<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print PPMP — {{ $ppmp->ppmp_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; background: #fff; color: #111; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="{{ route('ppmps.show', $ppmp) }}" class="btn btn-sm btn-outline-secondary">&larr; Back to PPMP</a>
        <button onclick="window.print()" class="btn btn-sm btn-success">Print / Save as PDF</button>
    </div>

    <div class="text-center border-bottom pb-3 mb-3">
        <div class="small text-uppercase">Republic of the Philippines</div>
        <h5 class="fw-bold mb-0">CARLOS HILADO MEMORIAL STATE UNIVERSITY</h5>
        <div class="fw-bold mt-2">PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP) — FY {{ $ppmp->fiscal_year }}</div>
    </div>

    <div class="row mb-3 small">
        <div class="col-6"><strong>End-User Unit:</strong> {{ $ppmp->organizationalUnit?->name }}</div>
        <div class="col-6 text-end"><strong>PPMP No.:</strong> {{ $ppmp->ppmp_no }} (Rev. v{{ $ppmp->revision_no }})</div>
        <div class="col-6"><strong>Status:</strong> {{ strtoupper($ppmp->status) }}</div>
        <div class="col-6 text-end"><strong>Total Estimated Budget:</strong> &#8369;{{ number_format((float) $ppmp->total_estimated_budget, 2) }}</div>
        @if ($ppmp->remarks)
            <div class="col-12 mt-1"><strong>Remarks / Purpose:</strong> {{ $ppmp->remarks }}</div>
        @endif
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Code</th>
                <th>General Description</th>
                <th>Unit</th>
                <th class="text-center">Annual Qty</th>
                <th class="text-center">Q1<br><span class="fw-normal" style="font-size: 10px;">Jan–Mar</span></th>
                <th class="text-center">Q2<br><span class="fw-normal" style="font-size: 10px;">Apr–Jun</span></th>
                <th class="text-center">Q3<br><span class="fw-normal" style="font-size: 10px;">Jul–Sep</span></th>
                <th class="text-center">Q4<br><span class="fw-normal" style="font-size: 10px;">Oct–Dec</span></th>
                <th>Mode of Procurement</th>
                <th class="text-end">Est. Unit Cost</th>
                <th class="text-end">Estimated Budget</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($ppmp->items as $item)
                <tr>
                    <td>{{ $item->catalogItem?->item_code ?? '—' }}</td>
                    <td>{{ $item->item_description }}</td>
                    <td>{{ $item->unit_of_measure }}</td>
                    <td class="text-center fw-semibold">{{ $item->quantity }}</td>
                    <td class="text-center">{{ $item->q1_qty }}</td>
                    <td class="text-center">{{ $item->q2_qty }}</td>
                    <td class="text-center">{{ $item->q3_qty }}</td>
                    <td class="text-center">{{ $item->q4_qty }}</td>
                    <td>{{ $item->procurement_mode }}</td>
                    <td class="text-end">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                    <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->estimated_total_cost, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold">
                <td colspan="3" class="text-end">TOTAL QUANTITIES &amp; BUDGET</td>
                <td class="text-center">{{ $ppmp->items->sum('quantity') }}</td>
                <td class="text-center">{{ $ppmp->items->sum('q1_qty') }}</td>
                <td class="text-center">{{ $ppmp->items->sum('q2_qty') }}</td>
                <td class="text-center">{{ $ppmp->items->sum('q3_qty') }}</td>
                <td class="text-center">{{ $ppmp->items->sum('q4_qty') }}</td>
                <td colspan="2" class="text-end">GRAND TOTAL</td>
                <td class="text-end">&#8369;{{ number_format((float) $ppmp->total_estimated_budget, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="row mt-5 pt-3 text-center small">
        <div class="col-6">
            <div>Prepared by:</div>
            <div class="fw-bold mt-4 text-decoration-underline">{{ $ppmp->preparedBy?->name }}</div>
            <div class="text-muted">End-User Unit Representative</div>
        </div>
        <div class="col-6">
            <div>Approved by:</div>
            <div class="fw-bold mt-4 text-decoration-underline">{{ $ppmp->approvedBy?->name ?? '___________________________' }}</div>
            <div class="text-muted">Approving Authority</div>
        </div>
    </div>
</body>
</html>
