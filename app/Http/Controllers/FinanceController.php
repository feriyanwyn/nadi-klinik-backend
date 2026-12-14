<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstallmentRequest;
use App\Models\Installment;
use App\Models\Payment;
use App\Models\Receivable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $period = $request->input('period', 'bulanan');
        if (! in_array($period, ['harian', 'bulanan', 'tahunan'], true)) {
            $period = 'bulanan';
        }

        $date = $request->input('date', today()->toDateString());
        $month = $request->input('month', today()->format('Y-m'));
        $year = (int) $request->input('year', today()->year);

        $paymentsQuery = Payment::with(['visit.patient', 'medicinePurchase', 'cashier'])
            ->where('paid_amount', '>', 0);

        $installmentsQuery = Installment::with(['receivable.patient', 'receivedBy']);

        if ($period === 'harian') {
            $paymentsQuery->whereDate('paid_at', $date);
            $installmentsQuery->whereDate('paid_at', $date);
        } elseif ($period === 'bulanan') {
            [$y, $m] = explode('-', $month) + [today()->year, today()->month];
            $paymentsQuery->whereYear('paid_at', (int) $y)->whereMonth('paid_at', (int) $m);
            $installmentsQuery->whereYear('paid_at', (int) $y)->whereMonth('paid_at', (int) $m);
        } else {
            $paymentsQuery->whereYear('paid_at', $year);
            $installmentsQuery->whereYear('paid_at', $year);
        }

        $payments = $paymentsQuery->latest('paid_at')->get();
        $totalIncome = (float) $payments->sum('paid_amount');
        $transactionCount = $payments->count();

        // Grafik ringkasan 7 hari terakhir atau 12 bulan
        $chartData = [];
        if ($period === 'tahunan') {
            for ($m = 1; $m <= 12; $m++) {
                $sum = (float) Payment::whereYear('paid_at', $year)->whereMonth('paid_at', $m)->sum('paid_amount');
                $chartData[] = [
                    'label' => now()->setMonth($m)->locale('id')->translatedFormat('M'),
                    'value' => $sum,
                ];
            }
        } else {
            for ($i = 6; $i >= 0; $i--) {
                $d = now()->subDays($i);
                $sum = (float) Payment::whereDate('paid_at', $d->toDateString())->sum('paid_amount');
                $chartData[] = [
                    'label' => $d->format('d/m'),
                    'value' => $sum,
                ];
            }
        }

        $receivables = Receivable::with(['patient', 'payment', 'installments'])
            ->orderByRaw("CASE WHEN status = 'lunas' THEN 1 ELSE 0 END")
            ->latest()
            ->get();

        $totalReceivableRemaining = (float) $receivables->where('status', '!=', 'lunas')->sum('remaining_debt');

        return view('finance.index', compact(
            'period',
            'date',
            'month',
            'year',
            'payments',
            'totalIncome',
            'transactionCount',
            'chartData',
            'receivables',
            'totalReceivableRemaining'
        ));
    }

    public function storeInstallment(StoreInstallmentRequest $request, Receivable $receivable): RedirectResponse
    {
        if ($receivable->status === 'lunas' || (float) $receivable->remaining_debt <= 0) {
            return back()->with('error', 'Piutang ini sudah lunas.');
        }

        DB::transaction(function () use ($request, $receivable) {
            $amount = min((float) $receivable->remaining_debt, (float) $request->input('amount'));

            Installment::create([
                'receivable_id' => $receivable->id,
                'received_by' => auth()->id(),
                'amount' => $amount,
                'payment_method' => $request->string('payment_method')->toString(),
                'paid_at' => now(),
                'notes' => $request->input('notes'),
            ]);

            $newRemaining = max(0, (float) $receivable->remaining_debt - $amount);
            $newStatus = $newRemaining <= 0 ? 'lunas' : 'nyicil';

            $receivable->update([
                'remaining_debt' => $newRemaining,
                'status' => $newStatus,
            ]);

            $payment = $receivable->payment;
            $payment->update([
                'paid_amount' => (float) $payment->paid_amount + $amount,
                'status' => $newRemaining <= 0 ? 'lunas' : 'nyicil',
            ]);
        });

        return redirect()->route('finance.index')
            ->with('success', 'Cicilan piutang berhasil dicatat.');
    }
}
