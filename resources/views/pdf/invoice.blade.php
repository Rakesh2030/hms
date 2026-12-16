<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $billing->invoice_number ?? 'Invoice #' . $billing->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header-table { width: 100%; border-bottom: 2px solid #0284c7; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #0284c7; }
        .muted { color: #64748b; font-size: 11px; }
        .badge-paid { display: inline-block; padding: 4px 10px; background: #dcfce7; color: #166534; font-weight: bold; border-radius: 4px; }
        .badge-unpaid { display: inline-block; padding: 4px 10px; background: #fee2e2; color: #991b1b; font-weight: bold; border-radius: 4px; }
        .info-table { width: 100%; margin-bottom: 20px; }
        .info-table td { vertical-align: top; width: 50%; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th { background: #f1f5f9; text-align: left; padding: 8px 10px; border: 1px solid #cbd5e1; font-size: 11px; text-transform: uppercase; }
        .items-table td { padding: 8px 10px; border: 1px solid #cbd5e1; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; font-size: 13px; background: #f8fafc; }
        .footer { margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 10px; text-align: center; font-size: 11px; color: #64748b; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                @if (!empty($settings?->logo) && file_exists(public_path($settings->logo)))
                    <img src="{{ public_path($settings->logo) }}" alt="Logo" style="max-height: 48px; margin-bottom: 6px;"><br>
                @endif
                <div class="title">{{ $settings->site_name ?? 'HMS Medicare' }}</div>
                <div class="muted">Official Hospital Invoice</div>
            </td>
            <td class="text-right">
                <div style="font-size: 16px; font-weight: bold;">{{ $billing->invoice_number ?? 'INV-' . $billing->id }}</div>
                <div class="muted">Billing Date: {{ $billing->billing_date }}</div>
                <div style="margin-top: 6px;">
                    @if ($billing->payment_status === 'paid')
                        <span class="badge-paid">PAID</span>
                    @else
                        <span class="badge-unpaid">UNPAID</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <strong>Billed To:</strong><br>
                {{ $billing->patient?->name ?? 'N/A' }}<br>
                @if (!empty($billing->patient?->email))
                    Email: {{ $billing->patient->email }}<br>
                @endif
                @if (!empty($billing->patient?->phone))
                    Phone: {{ $billing->patient->phone }}<br>
                @endif
                @if (!empty($billing->patient?->address))
                    Address: {{ $billing->patient->address }}
                @endif
            </td>
            <td class="text-right">
                @if ($billing->bedAllotment)
                    <strong>Admission Details:</strong><br>
                    Room: {{ $billing->bedAllotment->bed?->room?->room_number ?? 'N/A' }} ({{ $billing->bedAllotment->bed?->room?->room_type ?? 'Ward' }})<br>
                    Bed: {{ $billing->bedAllotment->bed?->bed_number ?? 'N/A' }}<br>
                    Admitted: {{ $billing->bedAllotment->allotment_date }}<br>
                    Discharged: {{ $billing->bedAllotment->discharge_date ?? 'N/A' }}
                @endif
                @if ($billing->payment_status === 'paid')
                    <br><strong>Payment Reference:</strong><br>
                    Gateway: {{ ucfirst($billing->gateway ?? 'manual') }}<br>
                    @if (!empty($billing->transaction_id))
                        Txn ID: {{ $billing->transaction_id }}<br>
                    @endif
                    @if ($billing->paid_at)
                        Paid At: {{ $billing->paid_at->format('Y-m-d H:i') }}
                    @endif
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($billing->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $item->total_price, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td>{{ $billing->notes ?: 'Hospital Services & Consultation' }}</td>
                    <td class="text-right">1</td>
                    <td class="text-right">{{ number_format((float) $billing->amount, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $billing->amount, 2) }}</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" class="text-right">Total Amount</td>
                <td class="text-right">{{ number_format((float) $billing->amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if (!empty($billing->notes))
        <p style="margin-top: 16px;"><strong>Notes:</strong> {{ $billing->notes }}</p>
    @endif

    <div class="footer">
        {{ $settings->footer_text ?? 'Thank you for choosing HMS Medicare.' }}
    </div>
</body>
</html>
