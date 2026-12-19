<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Weight Transaction {{ $transaction->transaction_id }}</title>
  <style>
    @page { size: A4; margin: 5mm; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #111; background: #fff; font: 10pt "DejaVu Sans", Arial, sans-serif; }
    .sheet { width: 100%; }
    .letterhead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111; }
    .letterhead td { padding: 0 0 9pt; vertical-align: middle; }
    .brand-mark { width: 52pt; }
    .brand-mark img { display: block; width: 45pt; height: 45pt; }
    .brand-copy { text-align: center; }
    .brand-copy h1 { margin: 0 0 4pt; font-size: 17pt; letter-spacing: -.3pt; }
    .brand-copy p { margin: 2pt 0 0; font-size: 7.3pt; line-height: 1.35; }
    .letterhead-spacer { width: 52pt; }
    .document-heading { width: 100%; margin: 11pt 0 8pt; border-collapse: collapse; }
    .document-heading td { vertical-align: bottom; }
    .eyebrow { margin: 0 0 3pt; color: #555; font-size: 7pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; }
    .document-heading h2 { margin: 0; font-size: 16pt; }
    .invoice-number { text-align: right; }
    .invoice-number span { display: block; margin-bottom: 3pt; color: #555; font-size: 7pt; text-transform: uppercase; }
    .invoice-number strong { font-size: 12pt; }
    .section-title { margin: 12pt 0 5pt; font-size: 9pt; font-weight: bold; text-transform: uppercase; letter-spacing: .45pt; }
    .info-grid { width: 100%; border-collapse: collapse; }
    .info-grid td { width: 50%; padding: 6pt 8pt; border: .6pt solid #b8b8b8; vertical-align: top; }
    .info-grid tr:nth-child(odd) td { background: #f5f5f5; }
    .field-label { display: block; margin-bottom: 2pt; color: #555; font-size: 7pt; text-transform: uppercase; }
    .field-value { font-size: 9pt; font-weight: bold; overflow-wrap: break-word; }
    .weight-table, .amount-table { width: 100%; border-collapse: collapse; }
    .weight-table th, .weight-table td, .amount-table th, .amount-table td { padding: 7pt 8pt; border: .7pt solid #222; text-align: left; }
    .weight-table th, .amount-table th { background: #eee; font-size: 8pt; text-transform: uppercase; }
    .weight-table td { font-size: 11pt; font-weight: bold; }
    .weight-table .net-cell { border-width: 1.3pt; }
    .amount-table td:last-child, .amount-table th:last-child { text-align: right; }
    .signature-table { width: 100%; margin-top: 38pt; border-collapse: collapse; page-break-inside: avoid; }
    .signature-table td { width: 33.33%; padding: 0 12pt; text-align: center; vertical-align: bottom; }
    .signature-line { height: 1pt; margin: 0 0 5pt; border-top: .7pt solid #111; }
    .signature-role { font-size: 8pt; font-weight: bold; }
    .signature-date { margin-top: 4pt; color: #444; font-size: 7pt; }
    .footer { margin-top: 15pt; padding-top: 6pt; border-top: .5pt solid #aaa; color: #555; font-size: 7pt; text-align: center; }
    @media screen {
      body { padding: 5mm; }
      .sheet { max-width: 190mm; margin: 0 auto; }
    }
  </style>
</head>
<body>
  @php
    $gross = (float) ($transaction->gross_weight ?? 0);
    $tare = (float) ($transaction->tare_weight ?? 0);
    $net = $gross - $tare;
  @endphp
  <main class="sheet">
    <table class="letterhead" role="presentation">
      <tr>
        <td class="brand-mark"><img src="{{ public_path('assets/images/weighhub-report-logo.png') }}" alt="WeighHub"></td>
        <td class="brand-copy">
          <h1>WeighHub</h1>
          <p><strong>OFFICE:</strong> 3 Shahid Tajuddin Ahmed Sharani, 3rd Floor, Maghbazar, Dhaka-1217 · 01705-478819 · 09611-525236</p>
          <p><strong>FEED MILL:</strong> Soling Bazar, Garobazar, Ghatail, Tangail · Mobile: 01705-463366</p>
        </td>
        <td class="letterhead-spacer"></td>
      </tr>
    </table>

    <table class="document-heading" role="presentation">
      <tr>
        <td>
          <p class="eyebrow">WeighHub · Scale record</p>
          <h2>Weight Transaction</h2>
        </td>
        <td class="invoice-number"><span>Transaction ID</span><strong>{{ $transaction->transaction_id ?? '—' }}</strong></td>
      </tr>
    </table>

    <p class="section-title">Transaction information</p>
    <table class="info-grid">
      <tr>
        <td><span class="field-label">Date &amp; time</span><span class="field-value">{{ optional($transaction->created_at)->format('d-m-Y H:i') ?? '—' }}</span></td>
        <td><span class="field-label">Vehicle number</span><span class="field-value">{{ $transaction->vehicle_no ?: '—' }}</span></td>
      </tr>
      <tr>
        <td><span class="field-label">Customer</span><span class="field-value">{{ $transaction->customer_name ?: 'N/A' }}</span></td>
        <td><span class="field-label">Vendor</span><span class="field-value">{{ $transaction->vendor_name ?: 'N/A' }}</span></td>
      </tr>
      <tr>
        <td><span class="field-label">Sector</span><span class="field-value">{{ $transaction->sector_name ?: 'N/A' }}</span></td>
        <td><span class="field-label">Status</span><span class="field-value">{{ ucfirst($transaction->status ?? 'N/A') }}</span></td>
      </tr>
    </table>

    <p class="section-title">Weight details · kg</p>
    <table class="weight-table">
      <thead><tr><th>Gross weight</th><th>Tare weight</th><th>Net weight</th></tr></thead>
      <tbody><tr>
        <td>{{ number_format($gross, 2) }} kg</td>
        <td>{{ number_format($tare, 2) }} kg</td>
        <td class="net-cell">{{ number_format($net, 2) }} kg</td>
      </tr></tbody>
    </table>

    @if((float) $transaction->price !== 0.0 || (float) $transaction->amount !== 0.0)
      <p class="section-title">Amount details</p>
      <table class="amount-table">
        <thead><tr><th>Rate per kg</th><th>Total amount</th></tr></thead>
        <tbody><tr>
          <td>{{ number_format((float) $transaction->price, 2) }} BDT</td>
          <td><strong>{{ number_format((float) $transaction->amount, 2) }} BDT</strong></td>
        </tr></tbody>
      </table>
    @endif

    <table class="signature-table" role="presentation">
      <tr>
        @foreach (['Prepared by', 'Received by', 'Authorized by'] as $role)
          <td><div class="signature-line"></div><div class="signature-role">{{ $role }}</div><div class="signature-date">Date: __________________</div></td>
        @endforeach
      </tr>
    </table>
    <div class="footer">Computer generated weighment record · WeighHub</div>
  </main>
</body>
</html>
