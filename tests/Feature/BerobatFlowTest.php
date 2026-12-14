<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Promo;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerobatFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_berobat_umum_complete_flow_reduces_medicine_stock_and_generates_pdf(): void
    {
        $this->seed();
        $user = User::where('email', 'admin@nadiklinik.id')->first();
        $medicine = Medicine::where('category', 'generik')->first();
        $initialStock = $medicine->stock;
        $promo = Promo::where('code', 'SEHAT10')->first();

        $this->actingAs($user);

        // 1. Registrasi Umum
        $this->post(route('berobat.storeRegistration', 'umum'), [
            'mode' => 'new',
            'name' => 'Pasien Uji Umum',
            'phone' => '08123456789',
            'gender' => 'L',
        ])->assertRedirect();

        $visit = Visit::latest('id')->first();
        $this->assertEquals('umum', $visit->type);

        // 2. Keluhan -> Tindakan
        $this->post(route('berobat.complaint.store', $visit), [
            'complaint_text' => 'Demam dan batuk',
            'diagnosis' => 'ISPA',
            'next_action' => 'tindakan',
        ])->assertRedirect(route('berobat.treatment', $visit));

        // 3. Tindakan + Resep Obat (qty 3)
        $this->post(route('berobat.treatment.store', $visit), [
            'action_name' => 'Konsultasi Dokter',
            'fee' => 100000,
            'final_notes' => 'Banyak istirahat',
            'medicines' => [
                ['medicine_id' => $medicine->id, 'quantity' => 3, 'dosage' => '3x1'],
            ],
        ])->assertRedirect(route('berobat.payment', $visit));

        $this->assertEquals($initialStock - 3, $medicine->fresh()->stock);

        // 4. Pembayaran dengan Promo
        $this->post(route('berobat.payment.store', $visit), [
            'method' => 'cash',
            'use_promo' => 'ya',
            'promo_id' => $promo->id,
        ])->assertRedirect(route('berobat.resume', $visit));

        $this->assertEquals('selesai', $visit->fresh()->status);

        // 5. Resume & Struk PDF
        $this->get(route('berobat.resume', $visit))->assertStatus(200)->assertSee('Pasien Uji Umum');
        $pdfRes = $this->get(route('berobat.pdf', $visit));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('content-type', 'application/pdf');
    }

    public function test_berobat_umum_referral_flow_uploads_letter(): void
    {
        Storage::fake('public');
        $this->seed();
        $user = User::where('email', 'dokter@nadiklinik.id')->first();
        $this->actingAs($user);

        $this->post(route('berobat.storeRegistration', 'umum'), [
            'mode' => 'new',
            'name' => 'Pasien Rujukan',
            'phone' => '08198765432',
            'gender' => 'P',
        ]);
        $visit = Visit::latest('id')->first();

        $this->post(route('berobat.complaint.store', $visit), [
            'complaint_text' => 'Nyeri dada akut',
            'next_action' => 'rujukan',
        ])->assertRedirect(route('berobat.referral', $visit));

        $this->post(route('berobat.referral.store', $visit), [
            'hospital_name' => 'RSUP Fatmawati',
            'department' => 'IGD / Jantung',
            'reason' => 'Memerlukan pemeriksaan EKG lanjut',
            'admin_fee' => 0,
            'letter_file' => UploadedFile::fake()->create('surat-rujukan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('berobat.payment', $visit));

        $this->assertNotNull($visit->fresh()->referral->letter_file_path);
    }

    public function test_berobat_kecantikan_new_member_and_piutang(): void
    {
        $this->seed();
        $user = User::where('email', 'resepsionis@nadiklinik.id')->first();
        $this->actingAs($user);

        $this->post(route('berobat.storeRegistration', 'kecantikan'), [
            'mode' => 'new_member',
            'name' => 'Cantika Dewi',
            'phone' => '081211122233',
            'gender' => 'P',
            'member_tier' => 'gold',
            'member_discount' => 15,
        ])->assertRedirect();

        $visit = Visit::latest('id')->first();
        $this->assertEquals('kecantikan', $visit->type);
        $this->assertEquals('member', $visit->beauty_customer_type);
        $this->assertTrue($visit->patient->isActiveMember());

        $this->post(route('berobat.complaint.store', $visit), [
            'complaint_text' => 'Perawatan anti-aging',
            'jenis_kulit' => 'Kering',
        ]);

        $this->post(route('berobat.treatment.store', $visit), [
            'action_name' => 'Laser Toning',
            'fee' => 500000,
        ]);

        $this->post(route('berobat.payment.store', $visit), [
            'method' => 'piutang',
            'use_promo' => 'tidak',
            'paid_amount' => 200000,
        ])->assertRedirect(route('berobat.resume', $visit));

        $this->assertEquals('nyicil', $visit->fresh()->payment->status);
        $this->assertEquals(300000, (float) $visit->fresh()->payment->receivable->remaining_debt);
    }
}
