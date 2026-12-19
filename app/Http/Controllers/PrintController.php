<?php
namespace App\Http\Controllers;

use App\Models\WeightTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PrintController extends Controller
{
    public function printReport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:120'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'columns' => ['required', 'array', 'max:20'],
            'columns.*' => ['required', 'string', 'max:80'],
            'rows' => ['present', 'array', 'max:2000'],
            'rows.*' => ['array', 'size:' . count((array) $request->input('columns'))],
            'rows.*.*' => ['nullable', 'string', 'max:500'],
            'notes' => ['sometimes', 'array', 'max:15'],
            'notes.*' => ['nullable', 'string', 'max:1200'],
            'details' => ['sometimes', 'array', 'size:' . count((array) $request->input('rows'))],
            'details.*' => ['nullable', 'string', 'max:1200'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $report = $validator->validated();
        ini_set('memory_limit', '768M');

        return Pdf::loadView('print.table-report', $report)
            ->setPaper('a4', $report['orientation'])
            ->stream('weighhub-report.pdf');
    }

    public function printInvoice($id)
    {
        $transaction = WeightTransaction::findOrFail($id);
        $pdf = Pdf::loadView('print.invoice', compact('transaction'));
        return $pdf->stream('Invoice_' . $transaction->transaction_id . '.pdf');
    }

    public function printPOS($id)
    {
        $transaction = WeightTransaction::findOrFail($id);
        return view('print.pos', compact('transaction'));
    }
}
