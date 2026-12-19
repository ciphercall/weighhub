<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>POS Receipt {{ $transaction->transaction_id }}</title>
  <style>
    @page { size: 80mm auto; margin: 3mm; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; background: #fff; color: #000; }
    body { font: 8.5pt Arial, Helvetica, sans-serif; }
    .receipt { width: 74mm; max-width: 100%; margin: 0 auto; }
    .brand { padding: 0 0 7px; text-align: center; border-bottom: 1px solid #000; }
    .brand img { display: block; width: 21mm; height: 17mm; margin: 0 auto 4px; object-fit: contain; filter: grayscale(1); }
    .brand h1 { margin: 0 0 3px; font-size: 11pt; line-height: 1.2; }
    .brand p { margin: 2px 0 0; font-size: 6.5pt; line-height: 1.3; }
    .receipt-title { display: flex; justify-content: space-between; gap: 6px; align-items: center; padding: 7px 0 5px; border-bottom: 1px dashed #000; }
    .receipt-title strong { font-size: 9pt; letter-spacing: .35px; text-transform: uppercase; }
    .receipt-id { text-align: right; }
    .receipt-id span { display: block; font-size: 6pt; text-transform: uppercase; }
    .receipt-id strong { font-size: 9pt; }
    .meta, .weights, .amounts { width: 100%; border-collapse: collapse; }
    .meta { margin-top: 4px; }
    .meta td { padding: 3px 0; vertical-align: top; }
    .meta tr + tr td { border-top: 1px dotted #999; }
    .key { width: 31%; font-weight: bold; }
    .value { width: 69%; text-align: right; overflow-wrap: anywhere; }
    .section-title { margin: 8px 0 3px; padding-bottom: 3px; border-bottom: 1px solid #000; font-size: 7pt; font-weight: bold; letter-spacing: .4px; text-transform: uppercase; }
    .weights th, .weights td { padding: 4px 2px; border-bottom: 1px solid #999; text-align: left; }
    .weights th { font-size: 6.5pt; text-transform: uppercase; }
    .weights td { font-size: 8pt; font-weight: bold; }
    .weights th:last-child, .weights td:last-child { text-align: right; }
    .weights .net-row td { border-top: 1px solid #000; border-bottom: 2px solid #000; font-size: 9pt; }
    .amounts { margin-top: 5px; }
    .amounts td { padding: 3px 0; }
    .amounts td:last-child { text-align: right; font-weight: bold; }
    .signatures { display: flex; gap: 8px; margin-top: 24px; page-break-inside: avoid; }
    .signature { flex: 1; border-top: 1px solid #000; padding-top: 4px; text-align: center; font-size: 6.5pt; font-weight: bold; }
    .footer { margin-top: 8px; padding-top: 5px; border-top: 1px dashed #000; text-align: center; font-size: 6.5pt; }
    @media screen {
      body { padding: 12px; }
      .receipt { padding: 8px; border: 1px solid #bbb; }
    }
  </style>
</head>
<body>
  @php
    $gross = (float) ($transaction->gross_weight ?? 0);
    $tare = (float) ($transaction->tare_weight ?? 0);
    $deduction = (float) ($transaction->deduction ?? $transaction->detractionQty ?? 0);
    $hasRealNet = isset($transaction->real_net) && $transaction->real_net !== '' && (float) $transaction->real_net > 0;
    $net = $hasRealNet ? (float) $transaction->real_net : ($gross - $tare - $deduction);
  @endphp
  <main class="receipt">
    <header class="brand">
      <img src="{{ asset('assets/images/weighhub-report-logo.png') }}" alt="WeighHub">
      <h1>WeighHub</h1>
      <p><strong>OFFICE:</strong> 3 Shahid Tajuddin Ahmed Sharani, 3rd Floor, Maghbazar, Dhaka-1217</p>
      <p>01705-478819 · 09611-525236</p>
      <p><strong>FEED MILL:</strong> Soling Bazar, Garobazar, Ghatail, Tangail · 01705-463366</p>
    </header>

    <div class="receipt-title">
      <strong>Weight Receipt</strong>
      <div class="receipt-id"><span>Transaction ID</span><strong>{{ $transaction->transaction_id ?? '—' }}</strong></div>
    </div>

    <table class="meta">
      <tr><td class="key">Date</td><td class="value">{{ optional($transaction->created_at)->format('d-m-Y H:i') ?? '—' }}</td></tr>
      <tr><td class="key">Vehicle</td><td class="value">{{ trim(($transaction->vehicle_type ? $transaction->vehicle_type . ' · ' : '') . ($transaction->vehicle_no ?? '')) ?: 'N/A' }}</td></tr>
      <tr><td class="key">Customer</td><td class="value">{{ $transaction->customer_name ?: 'N/A' }}</td></tr>
      <tr><td class="key">Vendor</td><td class="value">{{ $transaction->vendor_name ?: 'N/A' }}</td></tr>
      <tr><td class="key">Sector</td><td class="value">{{ $transaction->sector_name ?: 'N/A' }}</td></tr>
      <tr><td class="key">Material</td><td class="value">{{ $transaction->material ?: 'N/A' }}</td></tr>
    </table>

    <p class="section-title">Weight details · kg</p>
    <table class="weights">
      <thead><tr><th>Gross</th><th>Tare</th><th>Deduct</th></tr></thead>
      <tbody>
        <tr><td>{{ number_format($gross, 2) }}</td><td>{{ number_format($tare, 2) }}</td><td>{{ number_format($deduction, 2) }}</td></tr>
        <tr class="net-row"><td colspan="2">Net Weight</td><td>{{ number_format($net, 2) }}</td></tr>
      </tbody>
    </table>

    @if((float) $transaction->price !== 0.0 || (float) $transaction->amount !== 0.0)
      <table class="amounts">
        <tr><td>Rate / kg</td><td>{{ number_format((float) $transaction->price, 2) }} BDT</td></tr>
        <tr><td>Total amount</td><td>{{ number_format((float) $transaction->amount, 2) }} BDT</td></tr>
      </table>
    @endif

    @if(!empty($transaction->note))
      <p class="section-title">Note</p>
      <div>{{ $transaction->note }}</div>
    @endif

    <div class="signatures"><div class="signature">Customer Signature</div><div class="signature">Authorized By</div></div>
    <footer class="footer">Computer generated weighment receipt<br>Thank you</footer>
  </main>
</body>
</html>
