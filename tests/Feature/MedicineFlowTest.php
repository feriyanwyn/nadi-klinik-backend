<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_restock_and_add_new_medicine(): void
    {
        $this->seed();
        $apoteker = User::where('email', 'apoteker@nadiklinik.id')->first();
        $med = Medicine::first();
        $initial = $med->stock;

        $this->actingAs($apoteker);

        $this->post(route('medicines.stock.store'), [
            'mode' => 'restock',
            'medicine_id' => $med->id,
            'add_stock' => 15,
        ])->assertRedirect(route('medicines.index'));

        $this->assertEquals($initial + 15, $med->fresh()->stock);

        $this->post(route('medicines.stock.store'), [
            'mode' => 'new',
            'code' => 'OBT-999',
            'name' => 'Serum Baru Test',
            'category' => 'kecantikan',
            'unit' => 'botol',
            'stock' => 20,
            'price' => 195000,
        ])->assertRedirect(route('medicines.index'));

        $this->get(route('medicines.index'))->assertSee('Serum Baru Test');
    }

    public function test_medicine_purchase_without_visit_reduces_stock_and_generates_pdf(): void
    {
        $this->seed();
        $apoteker = User::where('email', 'apoteker@nadiklinik.id')->first();
        $med = Medicine::where('stock', '>=', 5)->first();
        $initial = $med->stock;

        $this->actingAs($apoteker);

        $this->post(route('medicines.purchase.store'), [
            'buyer_name' => 'Budi Pembeli',
            'buyer_phone' => '08123456780',
            'buyer_id_number' => '3174010101900001',
            'method' => 'qris',
            'items' => [
                ['medicine_id' => $med->id, 'quantity' => 2],
            ],
        ])->assertRedirect();

        $this->assertEquals($initial - 2, $med->fresh()->stock);

        $purchase = MedicinePurchase::latest('id')->first();
        $this->get(route('medicines.purchase.report', $purchase))
            ->assertStatus(200)
            ->assertSee('Budi Pembeli');

        $this->get(route('medicines.purchase.pdf', $purchase))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }
}
