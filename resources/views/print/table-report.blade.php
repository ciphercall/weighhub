<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $title }}</title>
  <style>
    @page { margin: 3mm; }
    body { margin: 0; font-family: "DejaVu Sans", sans-serif; color: #000; background: #fff; font-size: 8pt; }
    p { margin: 4px 0; }
    .letterhead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #000; }
    .letterhead td { vertical-align: middle; padding: 0 0 8pt; }
    .letterhead-mark { width: 50pt; }
    .letterhead-mark img { width: 44pt; height: 44pt; }
    .letterhead-address { text-align: center; font-size: 7pt; line-height: 1.35; }
    .letterhead-address h1 { font-size: 15pt; margin: 0 0 4pt; }
    .letterhead-address p { margin: 2pt 0 0; }
    .report-heading { font-size: 11pt; margin: 8pt 0 3pt; }
    .report-table { width: 100%; border-collapse: collapse; margin-top: 9pt; }
    .report-table thead { display: table-header-group; }
    .report-table tr { page-break-inside: avoid; }
    .report-table th, .report-table td { border: .5pt solid #000; padding: 4px; overflow-wrap: break-word; }
    .report-table th { border-bottom-width: 1pt; text-align: left; }
    .report-table-wide { table-layout: fixed; font-size: 6.5pt; }
    .report-table-wide th, .report-table-wide td { padding: 2pt 2.5pt; line-height: 1.15; overflow-wrap: anywhere; word-break: break-word; }
    .report-table-wide th:nth-child(1), .report-table-wide td:nth-child(1) { width: 3%; }
    .report-table-wide th:nth-child(2), .report-table-wide td:nth-child(2) { width: 4%; }
    .report-table-wide th:nth-child(3), .report-table-wide td:nth-child(3) { width: 6%; }
    .report-table-wide th:nth-child(4), .report-table-wide td:nth-child(4) { width: 8%; }
    .report-table-wide th:nth-child(5), .report-table-wide td:nth-child(5) { width: 5%; }
    .report-table-wide th:nth-child(6), .report-table-wide td:nth-child(6) { width: 6%; }
    .report-table-wide th:nth-child(7), .report-table-wide td:nth-child(7) { width: 4%; }
    .report-table-wide th:nth-child(8), .report-table-wide td:nth-child(8) { width: 6%; }
    .report-table-wide th:nth-child(9), .report-table-wide td:nth-child(9) { width: 8%; }
    .report-table-wide th:nth-child(10), .report-table-wide td:nth-child(10),
    .report-table-wide th:nth-child(11), .report-table-wide td:nth-child(11),
    .report-table-wide th:nth-child(12), .report-table-wide td:nth-child(12),
    .report-table-wide th:nth-child(13), .report-table-wide td:nth-child(13) { width: 6%; }
    .report-table-wide th:nth-child(14), .report-table-wide td:nth-child(14) { width: 5%; }
    .report-table-wide th:nth-child(15), .report-table-wide td:nth-child(15) { width: 8%; }
    .report-table-wide th:nth-child(16), .report-table-wide td:nth-child(16) { width: 6%; }
    .report-table-wide th:nth-child(17), .report-table-wide td:nth-child(17) { width: 7%; }
    .report-signatures { width: 100%; margin-top: 30pt; table-layout: fixed; page-break-inside: avoid; }
    .report-signatures td { width: 33.33%; padding: 0 8pt; text-align: center; }
    .signature-line { width: 82%; margin: 0 auto 6pt; border-top: .5pt solid #000; }
    .signature-date { display: block; margin-top: 5pt; }
  </style>
</head>
<body>
  <table class="letterhead" role="presentation">
    <tr>
      <td class="letterhead-mark">
        <img src="{{ public_path('assets/images/weighhub-report-logo.png') }}" alt="WeighHub logo">
      </td>
      <td class="letterhead-address">
        <h1>WeighHub</h1>
        <p><strong>OFFICE:</strong> 3 Shahid Tajuddin Ahmed Sharani, 3rd Floor, Maghbazar, Dhaka-1217 · 01705-478819 (Office) · 09611-525236 (IP)</p>
        <p><strong>FEED MILL:</strong> Soling Bazar, Garobazar, Ghatail, Tangail · Mobile: 01705-463366</p>
      </td>
      <td class="letterhead-mark"></td>
    </tr>
  </table>
  <h2 class="report-heading">{{ $title }}</h2>
  <p>{{ now()->format('d-m-Y H:i') }} · {{ count($rows) }} records</p>
  @foreach ($notes ?? [] as $note)
    <p>{{ $note }}</p>
  @endforeach
  <table class="report-table {{ count($columns) > 14 ? 'report-table-wide' : '' }}">
    <thead>
      <tr>
        @foreach ($columns as $column)
          <th>{{ $column }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $index => $row)
        <tr>
          @foreach ($row as $cell)
            <td>{{ $cell }}</td>
          @endforeach
        </tr>
        @if (!empty($details[$index]))
          <tr><td colspan="{{ count($columns) }}">{{ $details[$index] }}</td></tr>
        @endif
      @empty
        <tr><td colspan="{{ count($columns) }}">No records to print.</td></tr>
      @endforelse
    </tbody>
  </table>
  <table class="report-signatures" role="presentation">
    <tr>
      @foreach (['Prepared by', 'Checked by', 'Approved by'] as $role)
        <td>
          <div class="signature-line"></div>
          <strong>{{ $role }}</strong>
          <span class="signature-date">Date: __________________</span>
        </td>
      @endforeach
    </tr>
  </table>
</body>
</html>
