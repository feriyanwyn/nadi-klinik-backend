<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMedicinePurchaseRequest;
use App\Http\Requests\StoreMedicineStockRequest;
use App\Models\ClinicSetting;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\MedicinePurchaseItem;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MedicineController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $category = $request->string('category')->toString();

        $query = Medicine::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }
        if (in_array($category, ['generik', 'kecantikan'], true)) {
            $query->where('category', $category);
        }

        $medicines = $query->orderBy('category')->orderBy('name')->get();
        $allMedicines = Medicine::orderBy('name')->get();

        $totalItems = Medicine::count();
        $lowStockCount = Medicine::whereColumn('stock', '<=', 'min_stock')->count();

        return view('medicines.index', compact(
            'medicines',
            'allMedicines',
            'totalItems',
            'lowStockCount',
            'search',
            'category'
        ));
    }

    public function storeStock(StoreMedicineStockRequest $request): RedirectResponse
    {
        if ($request->input('mode') === 'restock') {
            $medicine = Medicine::findOrFail($request->integer('medicine_id'));
            $medicine->increment('stock', $request->integer('add_stock'));
            if ($request->filled('new_price')) {
                $medicine->update(['price' => $request->input('new_price')]);
            }

            return redirect()->route('medicines.index')
                ->with('success', "Stok {$medicine->name} berhasil ditambah {$request->integer('add_stock')} {$medicine->unit}.");
        }

        $medicine = Medicine::create([
            'code' => strtoupper($request->string('code')->toString()),
            'name' => $request->string('name')->toString(),
            'category' => $request->string('category')->toString(),
            'unit' => $request->string('unit')->toString(),
            'stock' => $request->integer('stock'),
            'min_stock' => $request->integer('min_stock', 5),
            'price' => $request->input('price'),
            'description' => $request->input('description'),
        ]);

        return redirect()->route('medicines.index')
            ->with('success', "Obat baru {$medicine->name} berhasil ditambahkan ke daftar stok.");
    }

    public function createPurchase(): View
    {
        $medicines = Medicine::where('stock', '>', 0)->orderBy('category')->orderBy('name')->get();
        $recentPurchases = MedicinePurchase::with('payment')->latest('purchased_at')->take(5)->get();

        return view('medicines.purchase', compact('medicines', 'recentPurchases'));
    }

    public function storePurchase(StoreMedicinePurchaseRequest $request): RedirectResponse
    {
        try {
            $purchase = DB::transaction(function () use ($request) {
                $purchase = MedicinePurchase::create([
                    'purchase_code' => 'POB-'.now()->format('Ymd').'-'.str_pad((string) ((MedicinePurchase::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
                    'buyer_name' => $request->string('buyer_name')->toString(),
                    'buyer_phone' => $request->string('buyer_phone')->toString(),
                    'buyer_id_number' => $request->string('buyer_id_number')->toString(),
                    'buyer_address' => $request->input('buyer_address'),
                    'served_by' => auth()->id(),
                    'total_amount' => 0,
                    'purchased_at' => now(),
                ]);

                $total = 0;
                foreach ($request->input('items') as $row) {
                    $medicine = Medicine::lockForUpdate()->findOrFail((int) $row['medicine_id']);
                    $qty = (int) $row['quantity'];

                    if ($medicine->stock < $qty) {
                        throw new \RuntimeException("Stok {$medicine->name} tidak cukup (tersisa {$medicine->stock} {$medicine->unit}).");
                    }

                    $medicine->decrement('stock', $qty);
                    $subtotal = (float) $medicine->price * $qty;
                    $total += $subtotal;

                    MedicinePurchaseItem::create([
                        'medicine_purchase_id' => $purchase->id,
                        'medicine_id' => $medicine->id,
                        'quantity' => $qty,
                        'unit_price' => $medicine->price,
                        'subtotal' => $subtotal,
                    ]);
                }

                $purchase->update(['total_amount' => $total]);

                Payment::create([
                    'invoice_number' => 'INV-'.now()->format('Ymd').'-'.str_pad((string) ((Payment::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
                    'medicine_purchase_id' => $purchase->id,
                    'cashier_id' => auth()->id(),
                    'method' => $request->string('method')->toString(),
                    'status' => 'lunas',
                    'subtotal' => $total,
                    'discount_amount' => 0,
                    'total_amount' => $total,
                    'paid_amount' => $total,
                    'paid_at' => now(),
                ]);

                return $purchase;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('medicines.purchase.report', $purchase)
            ->with('success', 'Pembelian obat berhasil diproses dan stok telah diperbarui.');
    }

    public function purchaseReport(MedicinePurchase $purchase): View
    {
        $purchase->load(['items.medicine', 'payment', 'servedBy']);

        return view('medicines.purchase-report', compact('purchase'));
    }

    public function purchaseReceiptPdf(MedicinePurchase $purchase): Response
    {
        $purchase->load(['items.medicine', 'payment', 'servedBy']);
        $clinic = ClinicSetting::current();

        $pdf = Pdf::loadView('pdf.purchase-receipt', compact('purchase', 'clinic'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream('struk-obat-'.$purchase->purchase_code.'.pdf');
    }
}
