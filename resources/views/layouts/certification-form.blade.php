@php
    $isPdfMode = $isPdf ?? false;
    $sealPath = public_path('images/diplahan-seal.png');
    $sealDataUri = file_exists($sealPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($sealPath)) : null;
    $logoPath = public_path('images/devemmz-logo.png');
    $logoDataUri = file_exists($logoPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath)) : null;

    $issuanceDate = ($certification?->issuance_date ?? now())->format('F d, Y');
    $issuedTo = $certification?->issued_to ?? $defaultIssuedTo ?? 'THE REQUESTING PARTY';
    $amountPaid = $certification?->amount_paid ?? \App\Models\SystemSetting::getValue('mcr.default_fee', 'P200.00');
    $orNumber = $certification?->or_number ?? '';
    $datePaid = $certification?->date_paid ?? $issuanceDate;
    $signatoryName = $certification?->signatory_name ?? \App\Models\SystemSetting::getValue('mcr.signatory_name', 'JOSEPH ABBEY F. VILLARUEL');
    $signatoryTitle = $certification?->signatory_title ?? \App\Models\SystemSetting::getValue('mcr.signatory_title', 'OIC-Municipal Civil Registrar');
    $verifiedByName = $certification?->verified_by_name ?? ($record->verifier?->name ?: $signatoryName);
    $verifiedByTitle = $certification?->verified_by_title ?? $signatoryTitle;
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>@yield('form-title', 'Civil Registry Form')</title>
        <style>
            @page {
                size: A4 portrait;
                margin: 18mm 20mm 16mm 20mm;
            }
            body {
                font-family: "Times New Roman", DejaVu Serif, Georgia, serif;
                font-size: 11.5pt;
                color: #111827;
                line-height: 1.38;
                margin: 0;
                padding: {{ $isPdfMode ? '0' : '22px' }};
                background: {{ $isPdfMode ? '#ffffff' : '#e2e8f0' }};
            }
            .toolbar {
                max-width: 780px;
                margin: 0 auto 14px auto;
                background: #0f2342;
                color: #fff;
                padding: 10px 16px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                font-family: Arial, sans-serif;
                font-size: 12px;
            }
            .toolbar-actions { display: flex; gap: 8px; align-items: center; }
            .btn {
                padding: 7px 14px;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 600;
                font-size: 12px;
                cursor: pointer;
                border: none;
            }
            .btn-primary { background: #1d4ed8; color: #fff; }
            .btn-light { background: #fff; color: #0f172a; }
            .sheet {
                position: relative;
                max-width: 780px;
                margin: 0 auto;
                background: #ffffff;
                padding: {{ $isPdfMode ? '0' : '42px 50px' }};
                box-shadow: {{ $isPdfMode ? 'none' : '0 8px 24px rgba(15, 23, 42, 0.14)' }};
            }
            .form-code {
                font-size: 10.5pt;
                line-height: 1.25;
                margin-bottom: 4px;
            }
            .office-header {
                text-align: center;
                margin-bottom: 6px;
                position: relative;
            }
            .office-header .line {
                font-size: 11pt;
                line-height: 1.3;
            }
            .office-header .province {
                text-transform: uppercase;
                letter-spacing: 0.4px;
            }
            .office-header .office-title {
                font-weight: bold;
                font-size: 11.5pt;
                letter-spacing: 0.5px;
                margin-top: 1px;
            }
            .header-rule {
                border-top: 1.6px solid #000000;
                margin-top: 4px;
                margin-bottom: 4px;
            }
            .issuance-date {
                text-align: right;
                font-size: 11pt;
                margin-bottom: 16px;
            }
            .salutation {
                font-weight: bold;
                font-size: 11.5pt;
                margin-bottom: 12px;
            }
            .intro {
                text-indent: 34px;
                margin-bottom: 14px;
                text-align: justify;
            }
            .u-val {
                display: inline-block;
                min-width: 24px;
                text-align: center;
                border-bottom: 1px solid #000;
                padding: 0 4px;
                font-weight: bold;
            }
            table.fields-table {
                width: 100%;
                border-collapse: collapse;
                margin: 6px 0 16px 0;
            }
            table.fields-table td {
                padding: 3.5px 4px;
                vertical-align: top;
                font-size: 11pt;
            }
            table.fields-table td.lbl {
                width: 36%;
                padding-left: 28px;
            }
            table.fields-table td.colon {
                width: 14px;
                text-align: center;
            }
            table.fields-table td.val {
                font-weight: normal;
            }
            table.fields-table td.val-bold {
                font-weight: bold;
                text-transform: uppercase;
            }
            table.marriage-table {
                width: 100%;
                border-collapse: collapse;
                margin: 6px 0 12px 0;
            }
            table.marriage-table th,
            table.marriage-table td {
                padding: 3.5px 5px;
                vertical-align: top;
                font-size: 10.8pt;
            }
            table.marriage-table th {
                text-align: left;
                font-weight: normal;
                padding-bottom: 6px;
            }
            table.marriage-table td.m-lbl {
                width: 25%;
            }
            table.marriage-table td.m-colon {
                width: 14px;
                text-align: center;
            }
            table.marriage-table td.m-party {
                width: 36%;
            }
            .issued-to {
                margin: 14px 0 24px 0;
            }
            .issued-to-name {
                border-bottom: 1px solid #000;
                padding: 0 8px;
                font-weight: bold;
                text-transform: uppercase;
            }
            .signatory-section {
                position: relative;
                width: 100%;
                margin-top: 12px;
                min-height: 118px;
            }
            .seal-watermark {
                position: absolute;
                right: 95px;
                top: 4px;
                width: 105px;
                height: 105px;
                opacity: 0.14;
                pointer-events: none;
            }
            .mcr-signatory {
                text-align: right;
                margin-bottom: 18px;
            }
            .mcr-signatory .sig-inner {
                display: inline-block;
                text-align: center;
                min-width: 250px;
                border-top: 1px solid #000;
                padding-top: 3px;
            }
            .sig-name {
                font-weight: bold;
                text-transform: uppercase;
                font-size: 11pt;
            }
            .sig-title {
                font-size: 10.5pt;
            }
            .verified-by-block {
                margin-top: 6px;
                margin-bottom: 20px;
            }
            .verified-by-block .ver-inner {
                display: inline-block;
                margin-left: 38px;
                text-align: center;
                min-width: 240px;
                border-top: 1px solid #000;
                padding-top: 3px;
                vertical-align: top;
            }
            table.or-table {
                border-collapse: collapse;
                margin-bottom: 18px;
                font-size: 10.8pt;
            }
            table.or-table td {
                padding: 2px 4px 2px 0;
            }
            .note-footer {
                font-style: italic;
                font-size: 10.5pt;
                margin-top: 8px;
            }
            @media print {
                body { background: #ffffff; padding: 0; }
                .no-print { display: none !important; }
                .sheet { box-shadow: none; padding: 0; max-width: 100%; }
            }
        </style>
    </head>
    <body>
        @if (! $isPdfMode)
            <div class="toolbar no-print">
                <div style="display:flex;align-items:center;gap:10px;">
                    @if ($logoDataUri)
                        <span style="background:#fff;padding:3px 8px;border-radius:5px;display:inline-flex;align-items:center;">
                            <img src="{{ $logoDataUri }}" alt="DEVEMMZ" style="height:22px;width:auto;">
                        </span>
                    @endif
                    <span>@yield('form-code') — {{ $record->registry_number }}</span>
                </div>
                <div class="toolbar-actions">
                    <button type="button" onclick="window.print()" class="btn btn-primary">Print Form</button>
                    @if ($certification)
                        <a href="{{ route('certifications.pdf', $certification) }}" class="btn btn-light">Download PDF</a>
                    @endif
                </div>
            </div>
        @endif

        <div class="sheet">
            <div class="form-code">
                <div>@yield('form-code')</div>
                <div>(@yield('form-subtitle'))</div>
            </div>

            <div class="office-header">
                <div class="line">Republic of the Philippines</div>
                @hasSection('show-region')
                    <div class="line">Region IX, Zamboanga Peninsula</div>
                @endif
                <div class="line province">PROVINCE OF ZAMBOANGA SIBUGAY</div>
                <div class="line">Municipality of Diplahan</div>
                <div class="office-title">OFFICE OF THE MUNICIPAL CIVIL REGISTRAR</div>
            </div>

            <div class="header-rule"></div>
            <div class="issuance-date">{{ $issuanceDate }}</div>

            <div class="salutation">TO WHOM IT MAY CONCERN:</div>

            @yield('form-body')

            <div class="issued-to">
                This certification is issued to <span class="issued-to-name">{{ $issuedTo }}</span> upon his/her request.
            </div>

            <div class="signatory-section">
                @if ($sealDataUri)
                    <img src="{{ $sealDataUri }}" alt="Seal of Diplahan" class="seal-watermark">
                @endif

                <div class="mcr-signatory">
                    <div class="sig-inner">
                        <div class="sig-name">{{ $signatoryName }}</div>
                        <div class="sig-title">{{ $signatoryTitle }}</div>
                    </div>
                </div>

                <div class="verified-by-block">
                    <span>Verified by:</span>
                    <div class="ver-inner">
                        <div class="sig-name">{{ $verifiedByName }}</div>
                        <div class="sig-title">{{ $verifiedByTitle }}</div>
                    </div>
                </div>
            </div>

            <table class="or-table">
                <tr>
                    <td style="width:115px;">Amount Paid</td>
                    <td style="width:14px;">:</td>
                    <td>{{ $amountPaid !== '' ? $amountPaid : '—' }}</td>
                </tr>
                <tr>
                    <td>O.R. Number</td>
                    <td>:</td>
                    <td>{{ $orNumber !== '' ? $orNumber : '—' }}</td>
                </tr>
                <tr>
                    <td>Date Paid</td>
                    <td>:</td>
                    <td>{{ $datePaid !== '' ? $datePaid : '—' }}</td>
                </tr>
            </table>

            <div class="note-footer">
                NOTE: A mark, erasure or alteration of any entry invalidates this certification.
            </div>
        </div>
    </body>
</html>
