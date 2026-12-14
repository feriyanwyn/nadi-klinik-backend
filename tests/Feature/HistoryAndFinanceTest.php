<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Receivable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_history_search_and_detail_page(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@nadiklinik.id')->first();
        $patient = Patient::first();

        $this->actingAs($user);

        $this->get(route('patients.index', ['q' => $patient->name]))
            ->assertStatus(200)
            ->assertSee($patient->name);

        $this->get(route('patients.show', $patient))
            ->assertStatus(200)
            ->assertSee($patient->medical_record_number);
    }

    public function test_finance_periods_and_receivable_installment_payment(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@nadiklinik.id')->first();
        $receivable = Receivable::where('status', 'nyicil')->firstOrFail();
        $remaining = (float) $receivable->remaining_debt;

        $this->actingAs($admin);

        foreach (['harian', 'bulanan', 'tahunan'] as $period) {
            $this->get(route('finance.index', ['period' => $period]))
                ->assertStatus(200)
                ->assertSee('Catatan keuangan');
        }

        // Bayar sisa piutang hingga lunas
        $this->post(route('finance.installment.store', $receivable), [
            'amount' => $remaining,
            'payment_method' => 'transfer',
            'notes' => 'Pelunasan penuh',
        ])->assertRedirect(route('finance.index'));

        $this->assertEquals('lunas', $receivable->fresh()->status);
        $this->assertEquals(0.0, (float) $receivable->fresh()->remaining_debt);
        $this->assertEquals('lunas', $receivable->payment->fresh()->status);
    }
}
