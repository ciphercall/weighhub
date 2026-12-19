@php
  $weightFields = [
    'Net: ' . number_format($transaction->gross_weight - $transaction->tare_weight, 2) . ' kg',
    'Gross: ' . number_format($transaction->gross_weight, 2) . ' kg',
    'Tare: ' . number_format($transaction->tare_weight, 2) . ' kg',
  ];
@endphp
<tr data-transaction-id="{{ $transaction->id }}">
  <td class="transactions-muted">{{ $number }}</td>
  <td><strong>{{ $transaction->transaction_id }}</strong></td>
  <td>{{ $transaction->vehicle_no }}</td>
  <td>{{ $transaction->customer_name ?? 'N/A' }}</td>
  <td>{{ $transaction->vendor_name ?? 'N/A' }}</td>
  <td class="transactions-weight" data-print-fields='@json($weightFields)'>
    <strong>{{ number_format($transaction->gross_weight - $transaction->tare_weight, 2) }} kg</strong>
    <span>G: {{ number_format($transaction->gross_weight, 2) }} / T: {{ number_format($transaction->tare_weight, 2) }}</span>
  </td>
  <td class="transactions-number">{{ number_format($transaction->price, 2) }}</td>
  <td class="transactions-number">{{ number_format($transaction->amount, 2) }}</td>
  <td>
    <span @class([
      'transactions-status',
      'transactions-status-active' => strtolower($transaction->status ?? '') === 'active',
      'transactions-status-completed' => strtolower($transaction->status ?? '') === 'completed',
    ])>{{ ucfirst($transaction->status) }}</span>
  </td>
  <td class="transactions-date">{{ \Carbon\Carbon::parse($transaction->created_at)->format('d-m-Y') }}</td>
  <td class="transactions-print" data-print-exclude>
    <div class="transactions-actions">
      <a href="{{ route('print.invoice', $transaction->id) }}" data-single-print>
        <i class="bi bi-file-earmark-text" aria-hidden="true"></i> A4 PDF
      </a>
      <a href="{{ route('print.pos', $transaction->id) }}" data-single-pos-print>
        <i class="bi bi-printer" aria-hidden="true"></i> POS Print
      </a>
    </div>
  </td>
</tr>
