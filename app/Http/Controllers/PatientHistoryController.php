<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $paymentStatus = $request->string('payment_status')->toString();

        $query = Patient::with(['member', 'visits' => fn ($q) => $q->with('payment')->latest('visited_at')]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('medical_record_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($paymentStatus, ['lunas', 'tidak_lunas', 'nyicil'], true)) {
            $query->whereHas('visits.payment', fn ($q) => $q->where('status', $paymentStatus));
        }

        $patients = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('patients.index', compact('patients', 'search', 'paymentStatus'));
    }

    public function show(Patient $patient): View
    {
        $patient->load([
            'member',
            'visits.doctor',
            'visits.complaint',
            'visits.treatments',
            'visits.prescription.items.medicine',
            'visits.referral',
            'visits.payment.promo',
            'receivables.installments',
        ]);

        return view('patients.show', compact('patient'));
    }
}
