<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Prescription #{{ $prescription->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header-table { width: 100%; border-bottom: 2px solid #0284c7; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #0284c7; }
        .muted { color: #64748b; font-size: 11px; }
        .info-table { width: 100%; margin-bottom: 20px; }
        .info-table td { vertical-align: top; width: 50%; }
        .rx-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 14px; border-radius: 6px; margin-bottom: 16px; }
        .rx-symbol { font-size: 20px; font-weight: bold; color: #0284c7; margin-bottom: 8px; }
        .text-right { text-align: right; }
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
                <div class="muted">Medical Prescription</div>
            </td>
            <td class="text-right">
                <div style="font-size: 15px; font-weight: bold;">Rx #{{ $prescription->id }}</div>
                <div class="muted">Date: {{ $prescription->prescription_date }}</div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <strong>Prescribed By:</strong><br>
                {{ $prescription->doctor?->name ?? 'N/A' }}<br>
                @if (!empty($prescription->doctor?->specialization))
                    {{ $prescription->doctor->specialization }}<br>
                @endif
                @if (!empty($prescription->doctor?->qualification))
                    {{ $prescription->doctor->qualification }}
                @endif
            </td>
            <td class="text-right">
                <strong>Patient:</strong><br>
                {{ $prescription->patient?->name ?? 'N/A' }}<br>
                @if (!empty($prescription->patient?->age) || !empty($prescription->patient?->gender))
                    Age/Gender: {{ $prescription->patient->age ?? '-' }} / {{ ucfirst($prescription->patient->gender ?? '-') }}<br>
                @endif
                @if (!empty($prescription->patient?->blood_group))
                    Blood Group: {{ $prescription->patient->blood_group }}
                @endif
            </td>
        </tr>
    </table>

    <div class="rx-box">
        <div class="rx-symbol">Rx — Prescribed Medicines</div>
        <div style="white-space: pre-line; line-height: 1.6;">{{ $prescription->medicines }}</div>
    </div>

    @if (!empty($prescription->notes))
        <div class="rx-box" style="background: #ffffff;">
            <strong>Clinical Notes / Instructions:</strong>
            <div style="white-space: pre-line; margin-top: 6px; line-height: 1.5;">{{ $prescription->notes }}</div>
        </div>
    @endif

    <div class="footer">
        {{ $settings->footer_text ?? 'HMS Medicare — Digitally Generated Prescription' }}
    </div>
</body>
</html>
