<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\StoreReferralRequest;
use App\Http\Requests\StoreTreatmentRequest;
use App\Http\Requests\StoreVisitPaymentRequest;
use App\Http\Requests\StoreVisitRegistrationRequest;
use App\Models\ClinicSetting;
use App\Models\Complaint;
use App\Models\Installment;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Promo;
use App\Models\Receivable;
use App\Models\Referral;
use App\Models\Treatment;
use App\Models\User;
use App\Models\Visit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BerobatController extends Controller
{
    public function index(): View
    {
        $todayCount = Visit::whereDate('visited_at', today())->count();
        $waitingCount = Visit::whereIn('status', ['antri', 'pemeriksaan', 'resep', 'rujukan', 'pembayaran'])->count();
        $doneTodayCount = Visit::whereDate('visited_at', today())->where('status', 'selesai')->count();

        $recentVisits = Visit::with(['patient', 'payment'])
            ->latest('visited_at')
            ->take(10)
            ->get();

        return view('berobat.index', compact(
            'todayCount',
            'waitingCount',
            'doneTodayCount',
            'recentVisits'
        ));
    }

    public function createUmum(): View
    {
        $patients = Patient::orderBy('name')->get();
        $doctors = User::whereHas('role', fn ($q) => $q->where('name', 'dokter'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('berobat.umum.registrasi', compact('patients', 'doctors'));
    }

    public function createKecantikan(): View
    {
        $memberPatients = Patient::whereHas('member', fn ($q) => $q->where('is_active', true))
            ->with('member')
            ->orderBy('name')
            ->get();
        $nonMemberPatients = Patient::whereDoesntHave('member')->orderBy('name')->get();
        $doctors = User::whereHas('role', fn ($q) => $q->where('name', 'dokter'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('berobat.kecantikan.registrasi', compact('memberPatients', 'nonMemberPatients', 'doctors'));
    }

    public function storeRegistration(StoreVisitRegistrationRequest $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, ['umum', 'kecantikan'], true), 404);

        $visit = DB::transaction(function () use ($request, $type) {
            $mode = $request->input('mode');
            $beautyCustomerType = null;

            if (in_array($mode, ['existing', 'member'], true)) {
                $patient = Patient::findOrFail($request->integer('patient_id'));
            } else {
                $nextNum = (Patient::max('id') ?? 0) + 1;
                $patient = Patient::create([
                    'medical_record_number' => sprintf('RM-%04d', $nextNum),
                    'name' => $request->string('name')->toString(),
                    'nik' => $request->input('nik'),
                    'gender' => $request->input('gender', 'P'),
                    'birth_date' => $request->input('birth_date'),
                    'phone' => $request->string('phone')->toString(),
                    'address' => $request->input('address'),
                    'allergies' => $request->input('allergies'),
                ]);

                if ($mode === 'new_member') {
                    $tier = $request->input('member_tier', 'silver');
                    $defaultDiscounts = ['silver' => 10, 'gold' => 15, 'platinum' => 20];
                    $discount = $request->filled('member_discount')
                        ? (float) $request->input('member_discount')
                        : ($defaultDiscounts[$tier] ?? 10);

                    Member::create([
                        'patient_id' => $patient->id,
                        'member_code' => sprintf('MBR-%04d', $patient->id),
                        'tier' => $tier,
                        'discount_percent' => $discount,
                        'joined_at' => today(),
                        'expired_at' => today()->addYear(),
                        'is_active' => true,
                    ]);
                }
            }

            if ($type === 'kecantikan') {
                $beautyCustomerType = in_array($mode, ['member', 'new_member'], true) || $patient->isActiveMember()
                    ? 'member'
                    : 'non_member';
            }

            $todayQueue = Visit::whereDate('visited_at', today())->where('type', $type)->count() + 1;

            return Visit::create([
                'visit_code' => 'KJN-'.now()->format('Ymd').'-'.str_pad((string) ((Visit::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
                'patient_id' => $patient->id,
                'registered_by' => auth()->id(),
                'doctor_id' => $request->input('doctor_id'),
                'type' => $type,
                'beauty_customer_type' => $beautyCustomerType,
                'queue_number' => $todayQueue,
                'status' => 'pemeriksaan',
                'visited_at' => now(),
            ]);
        });

        return redirect()->route('berobat.complaint', $visit)
            ->with('success', 'Pasien berhasil didaftarkan ke antrian #'.$visit->queue_number.'.');
    }

    public function showComplaint(Visit $visit): View
    {
        $visit->load(['patient.member', 'complaint', 'doctor']);

        return view('berobat.keluhan', compact('visit'));
    }

    public function storeComplaint(StoreComplaintRequest $request, Visit $visit): RedirectResponse
    {
        $vitalSigns = array_filter([
            'tensi' => $request->input('tensi'),
            'suhu' => $request->input('suhu'),
            'bb' => $request->input('bb'),
            'jenis_kulit' => $request->input('jenis_kulit'),
        ], fn ($v) => filled($v));

        Complaint::updateOrCreate(
            ['visit_id' => $visit->id],
            [
                'recorded_by' => auth()->id(),
                'complaint_text' => $request->string('complaint_text')->toString(),
                'diagnosis' => $request->input('diagnosis'),
                'vital_signs' => $vitalSigns ?: null,
            ]
        );

        $nextAction = $request->input('next_action', 'tindakan');
        if ($visit->type === 'umum' && $nextAction === 'rujukan') {
            $visit->update(['status' => 'rujukan']);

            return redirect()->route('berobat.referral', $visit);
        }

        $visit->update(['status' => 'resep']);

        return redirect()->route('berobat.treatment', $visit);
    }

    public function showTreatment(Visit $visit): View
    {
        $visit->load(['patient.member', 'complaint', 'treatments', 'prescription.items.medicine']);
        $medicines = Medicine::where('stock', '>', 0)
            ->orderByRaw("CASE WHEN category = ? THEN 0 ELSE 1 END", [$visit->type === 'kecantikan' ? 'kecantikan' : 'generik'])
            ->orderBy('name')
            ->get();

        return view('berobat.tindakan', compact('visit', 'medicines'));
    }

    public function storeTreatment(StoreTreatmentRequest $request, Visit $visit): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $visit) {
                // Kembalikan stok lama jika mengedit resep sebelum pembayaran
                if ($visit->prescription && $visit->prescription->status === 'diserahkan') {
                    foreach ($visit->prescription->items as $oldItem) {
                        $oldItem->medicine->increment('stock', $oldItem->quantity);
                    }
                    $visit->prescription->items()->delete();
                    $visit->prescription->delete();
                }

                $visit->treatments()->delete();
                Treatment::create([
                    'visit_id' => $visit->id,
                    'performed_by' => auth()->id(),
                    'action_name' => $request->string('action_name')->toString(),
                    'description' => $request->input('description'),
                    'fee' => $request->input('fee'),
                    'final_notes' => $request->input('final_notes'),
                ]);

                $rawItems = collect($request->input('medicines', []))
                    ->filter(fn ($row) => ! empty($row['medicine_id']) && ! empty($row['quantity']));

                if ($rawItems->isNotEmpty()) {
                    $prescription = Prescription::create([
                        'visit_id' => $visit->id,
                        'prescribed_by' => $visit->doctor_id ?? auth()->id(),
                        'dispensed_by' => auth()->id(),
                        'status' => 'diserahkan',
                        'notes' => $request->input('prescription_notes'),
                        'dispensed_at' => now(),
                    ]);

                    foreach ($rawItems as $row) {
                        $medicine = Medicine::lockForUpdate()->findOrFail((int) $row['medicine_id']);
                        $qty = (int) $row['quantity'];

                        if ($medicine->stock < $qty) {
                            throw new \RuntimeException("Stok {$medicine->name} tidak mencukupi (tersisa {$medicine->stock} {$medicine->unit}).");
                        }

                        $medicine->decrement('stock', $qty);

                        PrescriptionItem::create([
                            'prescription_id' => $prescription->id,
                            'medicine_id' => $medicine->id,
                            'quantity' => $qty,
                            'dosage' => $row['dosage'] ?? '-',
                            'unit_price' => $medicine->price,
                            'subtotal' => (float) $medicine->price * $qty,
                        ]);
                    }
                }

                $visit->update(['status' => 'pembayaran']);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('berobat.payment', $visit)
            ->with('success', 'Tindakan & resep obat berhasil disimpan. Stok obat otomatis diperbarui.');
    }

    public function showReferral(Visit $visit): View
    {
        $visit->load(['patient', 'complaint', 'referral']);

        return view('berobat.rujukan', compact('visit'));
    }

    public function storeReferral(StoreReferralRequest $request, Visit $visit): RedirectResponse
    {
        DB::transaction(function () use ($request, $visit) {
            $path = $request->file('letter_file')->store('referrals', 'public');

            Referral::updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'referred_by' => $visit->doctor_id ?? auth()->id(),
                    'hospital_name' => $request->string('hospital_name')->toString(),
                    'department' => $request->input('department'),
                    'reason' => $request->string('reason')->toString(),
                    'letter_file_path' => $path,
                    'referred_at' => now(),
                ]
            );

            $adminFee = (float) $request->input('admin_fee', 0);
            $visit->treatments()->delete();
            if ($adminFee > 0) {
                Treatment::create([
                    'visit_id' => $visit->id,
                    'performed_by' => auth()->id(),
                    'action_name' => 'Konsultasi & Administrasi Rujukan RS',
                    'fee' => $adminFee,
                    'final_notes' => 'Dirujuk ke '.$request->string('hospital_name')->toString(),
                ]);
            }

            $visit->update(['status' => 'pembayaran']);
        });

        return redirect()->route('berobat.payment', $visit)
            ->with('success', 'Surat rujukan dokter berhasil dilampirkan.');
    }

    public function showPayment(Visit $visit): View
    {
        $visit->load(['patient.member', 'treatments', 'prescription.items.medicine', 'referral', 'payment']);
        $subtotal = $visit->calculateSubtotal();

        $promos = Promo::where('is_active', true)
            ->where(function ($q) use ($visit) {
                $q->where('applicable_to', 'all')->orWhere('applicable_to', $visit->type);
            })
            ->orderBy('name')
            ->get();

        return view('berobat.pembayaran', compact('visit', 'subtotal', 'promos'));
    }

    public function storePayment(StoreVisitPaymentRequest $request, Visit $visit): RedirectResponse
    {
        DB::transaction(function () use ($request, $visit) {
            $visit->load(['patient.member', 'treatments', 'prescription.items']);
            $subtotal = $visit->calculateSubtotal();
            $method = $request->string('method')->toString();

            $promo = null;
            $discountAmount = 0.0;

            if ($request->input('use_promo') === 'ya' && $request->filled('promo_id')) {
                $promo = Promo::find($request->integer('promo_id'));
                if ($promo) {
                    $discountAmount = $promo->calculateDiscount($subtotal);
                }
            }

            // Member discount jika metode member dan pasien adalah member aktif
            if ($method === 'member' && $visit->patient->isActiveMember()) {
                $memberPct = (float) $visit->patient->member->discount_percent;
                $memberDiscount = round(($subtotal - $discountAmount) * ($memberPct / 100), 2);
                $discountAmount += $memberDiscount;
            }

            $totalAmount = max(0, $subtotal - $discountAmount);
            $paidAmount = $totalAmount;
            $status = 'lunas';

            if ($method === 'gratis') {
                $totalAmount = 0;
                $paidAmount = 0;
                $status = 'gratis';
            } elseif ($method === 'piutang') {
                $dp = min($totalAmount, max(0, (float) $request->input('paid_amount', 0)));
                $paidAmount = $dp;
                $status = $dp > 0 && $dp < $totalAmount ? 'nyicil' : ($dp >= $totalAmount ? 'lunas' : 'tidak_lunas');
            }

            $payment = Payment::updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'invoice_number' => 'INV-'.now()->format('Ymd').'-'.str_pad((string) ((Payment::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
                    'promo_id' => $promo?->id,
                    'cashier_id' => auth()->id(),
                    'method' => $method,
                    'status' => $status,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'paid_at' => now(),
                    'notes' => $request->input('notes'),
                ]
            );

            if ($method === 'piutang' && $status !== 'lunas') {
                $remaining = max(0, $totalAmount - $paidAmount);
                $receivable = Receivable::updateOrCreate(
                    ['payment_id' => $payment->id],
                    [
                        'patient_id' => $visit->patient_id,
                        'total_debt' => $totalAmount,
                        'remaining_debt' => $remaining,
                        'due_date' => $request->input('due_date') ?: today()->addDays(14)->toDateString(),
                        'status' => $paidAmount > 0 ? 'nyicil' : 'belum_lunas',
                    ]
                );

                if ($paidAmount > 0) {
                    Installment::create([
                        'receivable_id' => $receivable->id,
                        'received_by' => auth()->id(),
                        'amount' => $paidAmount,
                        'payment_method' => 'cash',
                        'paid_at' => now(),
                        'notes' => 'Pembayaran uang muka (DP)',
                    ]);
                }
            }

            $visit->update(['status' => 'selesai']);
        });

        return redirect()->route('berobat.resume', $visit)
            ->with('success', 'Pembayaran berhasil dicatat dan resume pengobatan siap dicetak.');
    }

    public function resume(Visit $visit): View
    {
        $visit->load([
            'patient.member',
            'doctor',
            'complaint',
            'treatments',
            'prescription.items.medicine',
            'referral',
            'payment.promo',
        ]);

        return view('berobat.resume', compact('visit'));
    }

    public function receiptPdf(Visit $visit): Response
    {
        $visit->load([
            'patient.member',
            'doctor',
            'complaint',
            'treatments',
            'prescription.items.medicine',
            'referral',
            'payment.promo',
        ]);
        $clinic = ClinicSetting::current();

        $pdf = Pdf::loadView('pdf.visit-receipt', compact('visit', 'clinic'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream('struk-'.$visit->visit_code.'.pdf');
    }

    public function continue(Visit $visit): RedirectResponse
    {
        return match ($visit->status) {
            'antri', 'pemeriksaan' => redirect()->route('berobat.complaint', $visit),
            'resep' => redirect()->route('berobat.treatment', $visit),
            'rujukan' => redirect()->route('berobat.referral', $visit),
            'pembayaran' => redirect()->route('berobat.payment', $visit),
            default => redirect()->route('berobat.resume', $visit),
        };
    }
}
