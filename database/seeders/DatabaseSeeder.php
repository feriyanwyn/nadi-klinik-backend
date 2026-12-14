<?php

namespace Database\Seeders;

use App\Models\ClinicSetting;
use App\Models\Complaint;
use App\Models\Installment;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\MedicinePurchaseItem;
use App\Models\Member;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Promo;
use App\Models\Receivable;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ClinicSetting::create([
            'name' => 'Nadi Klinik — Umum & Estetika',
            'address' => 'Jl. Kesehatan Raya No. 88, Kebayoran Baru, Jakarta Selatan',
            'phone' => '(021) 555-0188',
            'email' => 'layanan@nadiklinik.id',
            'receipt_footer' => 'Terima kasih atas kepercayaan Anda. Semoga sehat & tampil percaya diri selalu.',
        ]);

        // 1. Roles
        $rolesData = [
            ['name' => 'admin', 'display_name' => 'Admin / Pemilik', 'description' => 'Akses penuh seluruh modul, pengaturan, dan laporan keuangan'],
            ['name' => 'resepsionis', 'display_name' => 'Resepsionis', 'description' => 'Registrasi pasien, kelola antrian, dan pembayaran'],
            ['name' => 'dokter', 'display_name' => 'Dokter', 'description' => 'Sistem RME: diagnosis, pemeriksaan, tindakan, resep obat, rujukan'],
            ['name' => 'apoteker', 'display_name' => 'Apoteker', 'description' => 'Pembuatan & penyerahan resep obat, kelola stok obat'],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['name']] = Role::create($r);
        }

        // 2. Users (3 per role)
        $password = Hash::make('password');

        $usersSeed = [
            // Admin
            ['role' => 'admin', 'name' => 'Dr. Hendra Wijaya (Pemilik)', 'email' => 'admin@nadiklinik.id', 'phone' => '08111000001'],
            ['role' => 'admin', 'name' => 'Siti Rahmawati (Admin 2)', 'email' => 'admin2@nadiklinik.id', 'phone' => '08111000002'],
            ['role' => 'admin', 'name' => 'Budi Santoso (Admin 3)', 'email' => 'admin3@nadiklinik.id', 'phone' => '08111000003'],
            // Resepsionis
            ['role' => 'resepsionis', 'name' => 'Rina Kartika', 'email' => 'resepsionis@nadiklinik.id', 'phone' => '08122000001'],
            ['role' => 'resepsionis', 'name' => 'Dewi Lestari', 'email' => 'resepsionis2@nadiklinik.id', 'phone' => '08122000002'],
            ['role' => 'resepsionis', 'name' => 'Ayu Permata', 'email' => 'resepsionis3@nadiklinik.id', 'phone' => '08122000003'],
            // Dokter
            ['role' => 'dokter', 'name' => 'dr. Andi Pratama', 'email' => 'dokter@nadiklinik.id', 'phone' => '08133000001'],
            ['role' => 'dokter', 'name' => 'dr. Nadia Kusuma, Sp.KK', 'email' => 'dokter2@nadiklinik.id', 'phone' => '08133000002'],
            ['role' => 'dokter', 'name' => 'dr. Fajar Nugroho', 'email' => 'dokter3@nadiklinik.id', 'phone' => '08133000003'],
            // Apoteker
            ['role' => 'apoteker', 'name' => 'apt. Maya Sari, S.Farm', 'email' => 'apoteker@nadiklinik.id', 'phone' => '08144000001'],
            ['role' => 'apoteker', 'name' => 'apt. Rizky Ramadhan, S.Farm', 'email' => 'apoteker2@nadiklinik.id', 'phone' => '08144000002'],
            ['role' => 'apoteker', 'name' => 'apt. Putri Amelia, S.Farm', 'email' => 'apoteker3@nadiklinik.id', 'phone' => '08144000003'],
        ];

        $usersByRole = [];
        foreach ($usersSeed as $u) {
            $user = User::create([
                'role_id' => $roles[$u['role']]->id,
                'name' => $u['name'],
                'email' => $u['email'],
                'phone' => $u['phone'],
                'is_active' => true,
                'password' => $password,
            ]);
            $usersByRole[$u['role']][] = $user;
        }

        // 3. 20 Patients + 6 Active Members
        $patientNames = [
            ['Ahmad Fauzi', 'L', '1988-03-12', '08128001001', 'Jl. Melati No. 12, Jakarta'],
            ['Siti Nurhaliza', 'P', '1995-07-24', '08128001002', 'Jl. Mawar No. 45, Jakarta'],
            ['Bambang Pamungkas', 'L', '1982-11-05', '08128001003', 'Jl. Anggrek No. 8, Depok'],
            ['Citra Kirana', 'P', '1997-01-19', '08128001004', 'Jl. Kenanga No. 21, Tangerang'],
            ['Dedi Mulyadi', 'L', '1979-06-30', '08128001005', 'Jl. Sudirman No. 102, Bekasi'],
            ['Eka Putri', 'P', '1999-09-14', '08128001006', 'Jl. Dahlia No. 3, Jakarta'],
            ['Farhan Hakim', 'L', '1991-04-02', '08128001007', 'Jl. Cempaka No. 17, Jakarta'],
            ['Gita Savitri', 'P', '1994-12-27', '08128001008', 'Jl. Kemang Timur No. 9, Jakarta'],
            ['Hendra Setiawan', 'L', '1985-08-15', '08128001009', 'Jl. Fatmawati No. 55, Jakarta'],
            ['Intan Nuraini', 'P', '1996-05-08', '08128001010', 'Jl. Antasari No. 30, Jakarta'],
            ['Joko Susilo', 'L', '1975-02-21', '08128001011', 'Jl. Cipete Raya No. 14, Jakarta'],
            ['Kartika Putri', 'P', '1993-10-11', '08128001012', 'Jl. Panglima Polim No. 6, Jakarta'],
            ['Lukman Hakim', 'L', '1990-07-03', '08128001013', 'Jl. Radio Dalam No. 41, Jakarta'],
            ['Mawar Eva', 'P', '2000-03-29', '08128001014', 'Jl. Senopati No. 19, Jakarta'],
            ['Nugroho Adi', 'L', '1987-12-09', '08128001015', 'Jl. Gandaria No. 27, Jakarta'],
            ['Olivia Jensen', 'P', '1998-06-18', '08128001016', 'Jl. Blok M No. 5, Jakarta'],
            ['Pratama Arhan', 'L', '2001-12-21', '08128001017', 'Jl. Lebak Bulus No. 11, Jakarta'],
            ['Qory Sandioriva', 'P', '1992-08-17', '08128001018', 'Jl. Pondok Indah No. 72, Jakarta'],
            ['Raffi Ahmad', 'L', '1987-02-17', '08128001019', 'Jl. Andara No. 1, Depok'],
            ['Shinta Bachir', 'P', '1995-11-23', '08128001020', 'Jl. Tebet Barat No. 33, Jakarta'],
        ];

        $patients = [];
        foreach ($patientNames as $idx => $p) {
            $num = $idx + 1;
            $patient = Patient::create([
                'medical_record_number' => sprintf('RM-%04d', $num),
                'name' => $p[0],
                'nik' => '317401'.str_pad((string) (1000000000 + $num * 12345), 10, '0', STR_PAD_LEFT),
                'gender' => $p[1],
                'birth_date' => $p[2],
                'phone' => $p[3],
                'address' => $p[4],
                'allergies' => $num % 5 === 0 ? 'Alergi Penisilin' : null,
            ]);
            $patients[] = $patient;

            if (in_array($num, [2, 4, 6, 8, 12, 16], true)) {
                $tiers = ['silver' => 10, 'gold' => 15, 'platinum' => 20];
                $tier = $num % 4 === 0 ? 'platinum' : ($num % 3 === 0 ? 'gold' : 'silver');
                Member::create([
                    'patient_id' => $patient->id,
                    'member_code' => sprintf('MBR-%04d', $num),
                    'tier' => $tier,
                    'discount_percent' => $tiers[$tier],
                    'joined_at' => now()->subMonths(rand(1, 10))->toDateString(),
                    'expired_at' => now()->addMonths(rand(6, 12))->toDateString(),
                    'is_active' => true,
                    'notes' => 'Member aktif perawatan kecantikan',
                ]);
            }
        }

        // 4. 30 Medicines (15 Generik + 15 Kecantikan)
        $medicinesData = [
            // 15 Obat Generik
            ['OBT-001', 'Paracetamol 500mg', 'generik', 'strip', 120, 15, 8000, 'Pereda demam dan nyeri ringan'],
            ['OBT-002', 'Amoxicillin 500mg', 'generik', 'strip', 85, 10, 18000, 'Antibiotik spektrum luas'],
            ['OBT-003', 'Ibuprofen 400mg', 'generik', 'strip', 70, 10, 12000, 'Anti-inflamasi dan pereda nyeri'],
            ['OBT-004', 'Cetirizine 10mg', 'generik', 'strip', 95, 15, 10000, 'Antihistamin untuk alergi'],
            ['OBT-005', 'Omeprazole 20mg', 'generik', 'strip', 60, 10, 22000, 'Obat asam lambung dan GERD'],
            ['OBT-006', 'Antasida Doen', 'generik', 'botol', 40, 8, 15000, 'Sirup pereda maag'],
            ['OBT-007', 'OBH Combi Batuk', 'generik', 'botol', 50, 10, 20000, 'Sirup obat batuk berdahak'],
            ['OBT-008', 'Vitamin C 500mg', 'generik', 'strip', 150, 20, 14000, 'Suplemen daya tahan tubuh'],
            ['OBT-009', 'Amlodipine 5mg', 'generik', 'strip', 65, 10, 16000, 'Obat hipertensi'],
            ['OBT-010', 'Metformin 500mg', 'generik', 'strip', 80, 10, 15000, 'Obat diabetes melitus tipe 2'],
            ['OBT-011', 'Salbutamol 2mg', 'generik', 'strip', 45, 8, 11000, 'Bronkodilator untuk asma'],
            ['OBT-012', 'Asam Mefenamat 500mg', 'generik', 'strip', 90, 15, 12500, 'Pereda nyeri gigi dan otot'],
            ['OBT-013', 'Oralit Sachet', 'generik', 'sachet', 110, 20, 3500, 'Cairan rehidrasi diare'],
            ['OBT-014', 'Betadine Antiseptik 30ml', 'generik', 'botol', 35, 5, 28000, 'Antiseptik luka luar'],
            ['OBT-015', 'Neurobion Forte', 'generik', 'strip', 55, 10, 32000, 'Vitamin neurotropik'],
            // 15 Obat & Produk Kecantikan
            ['KCN-001', 'Krim Pagi Brightening SPF 30', 'kecantikan', 'pot', 42, 8, 125000, 'Melindungi dan mencerahkan wajah'],
            ['KCN-002', 'Krim Malam Retinol 0.5%', 'kecantikan', 'pot', 38, 8, 145000, 'Regenerasi kulit malam hari'],
            ['KCN-003', 'Facial Wash Gentle Amino', 'kecantikan', 'botol', 60, 10, 85000, 'Pembersih wajah lembut semua tipe kulit'],
            ['KCN-004', 'Serum Vitamin C + Niacinamide', 'kecantikan', 'botol', 48, 8, 165000, 'Mencerahkan flek hitam dan kusam'],
            ['KCN-005', 'Serum Hyaluronic Acid 2%', 'kecantikan', 'botol', 35, 8, 155000, 'Melembapkan kulit secara mendalam'],
            ['KCN-006', 'Acne Spot Gel Salicylic', 'kecantikan', 'tube', 52, 10, 75000, 'Mengatasi jerawat aktif dengan cepat'],
            ['KCN-007', 'Sunscreen UV Defense SPF 50', 'kecantikan', 'tube', 64, 10, 110000, 'Tabir surya bebas whitecast'],
            ['KCN-008', 'Toner Soothing Centella', 'kecantikan', 'botol', 44, 8, 95000, 'Menenangkan kulit kemerahan dan sensitif'],
            ['KCN-009', 'Krim Iritasi Post-Laser', 'kecantikan', 'tube', 30, 5, 120000, 'Perawatan pasca tindakan laser/peeling'],
            ['KCN-010', 'Peeling Solution AHA BHA', 'kecantikan', 'botol', 25, 5, 135000, 'Eksfoliasi kimiawi ringan'],
            ['KCN-011', 'Eye Cream Peptide Complex', 'kecantikan', 'tube', 28, 5, 150000, 'Mengurangi kantung mata dan garis halus'],
            ['KCN-012', 'Moisturizer Ceramide Barrier', 'kecantikan', 'pot', 46, 8, 130000, 'Memperkuat skin barrier'],
            ['KCN-013', 'Micellar Cleansing Water', 'kecantikan', 'botol', 55, 10, 68000, 'Pembersih makeup dan kotoran'],
            ['KCN-014', 'Collagen Drink Sachet Box', 'kecantikan', 'sachet', 70, 15, 45000, 'Suplemen kolagen harian'],
            ['KCN-015', 'Lip Balm Repair SPF 15', 'kecantikan', 'tube', 50, 10, 55000, 'Pelembap dan pencerah bibir'],
        ];

        $medicines = [];
        foreach ($medicinesData as $m) {
            $medicines[] = Medicine::create([
                'code' => $m[0],
                'name' => $m[1],
                'category' => $m[2],
                'unit' => $m[3],
                'stock' => $m[4],
                'min_stock' => $m[5],
                'price' => $m[6],
                'description' => $m[7],
            ]);
        }

        // 5. Promos
        $promo1 = Promo::create([
            'code' => 'SEHAT10',
            'name' => 'Diskon Klinik Sehat 10%',
            'description' => 'Potongan 10% untuk semua layanan umum',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'applicable_to' => 'umum',
            'is_active' => true,
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_until' => now()->addMonths(6)->toDateString(),
        ]);

        $promo2 = Promo::create([
            'code' => 'GLOW20',
            'name' => 'Promo Glowing 20%',
            'description' => 'Diskon 20% khusus perawatan kecantikan',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'applicable_to' => 'kecantikan',
            'is_active' => true,
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_until' => now()->addMonths(6)->toDateString(),
        ]);

        Promo::create([
            'code' => 'HEMAT25K',
            'name' => 'Potongan Langsung Rp 25.000',
            'description' => 'Potongan Rp 25.000 untuk transaksi apapun',
            'discount_type' => 'fixed',
            'discount_value' => 25000,
            'applicable_to' => 'all',
            'is_active' => true,
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_until' => now()->addMonths(6)->toDateString(),
        ]);

        // 6. Sample Completed & Active Visits + Financial Data
        $resepsionis = $usersByRole['resepsionis'][0];
        $dokterUmum = $usersByRole['dokter'][0];
        $dokterEstetika = $usersByRole['dokter'][1];
        $apoteker = $usersByRole['apoteker'][0];

        // Visit 1: Umum Lunas (3 days ago)
        $v1 = Visit::create([
            'visit_code' => 'KJN-20261211-0001',
            'patient_id' => $patients[0]->id,
            'registered_by' => $resepsionis->id,
            'doctor_id' => $dokterUmum->id,
            'type' => 'umum',
            'queue_number' => 1,
            'status' => 'selesai',
            'visited_at' => now()->subDays(3)->setHour(9)->setMinute(30),
        ]);
        Complaint::create([
            'visit_id' => $v1->id,
            'recorded_by' => $dokterUmum->id,
            'complaint_text' => 'Demam tinggi 3 hari, nyeri tenggorokan, dan pusing.',
            'vital_signs' => ['tensi' => '120/80', 'suhu' => '38.4', 'bb' => '68'],
            'diagnosis' => 'Faringitis Akut (ISPA)',
        ]);
        Treatment::create([
            'visit_id' => $v1->id,
            'performed_by' => $dokterUmum->id,
            'action_name' => 'Pemeriksaan Fisik & Konsultasi Dokter Umum',
            'description' => 'Pemeriksaan THT dan pemberian terapi oral',
            'fee' => 85000,
            'final_notes' => 'Istirahat cukup, perbanyak minum air hangat.',
        ]);
        $rx1 = Prescription::create([
            'visit_id' => $v1->id,
            'prescribed_by' => $dokterUmum->id,
            'dispensed_by' => $apoteker->id,
            'status' => 'diserahkan',
            'dispensed_at' => now()->subDays(3)->setHour(10),
        ]);
        PrescriptionItem::create([
            'prescription_id' => $rx1->id,
            'medicine_id' => $medicines[0]->id,
            'quantity' => 2,
            'dosage' => '3x1 tablet setelah makan',
            'unit_price' => $medicines[0]->price,
            'subtotal' => $medicines[0]->price * 2,
        ]);
        PrescriptionItem::create([
            'prescription_id' => $rx1->id,
            'medicine_id' => $medicines[1]->id,
            'quantity' => 1,
            'dosage' => '3x1 kapsul sampai habis',
            'unit_price' => $medicines[1]->price,
            'subtotal' => $medicines[1]->price,
        ]);
        $sub1 = 85000 + ($medicines[0]->price * 2) + $medicines[1]->price;
        $disc1 = $promo1->calculateDiscount($sub1);
        Payment::create([
            'invoice_number' => 'INV-20261211-0001',
            'visit_id' => $v1->id,
            'promo_id' => $promo1->id,
            'cashier_id' => $resepsionis->id,
            'method' => 'qris',
            'status' => 'lunas',
            'subtotal' => $sub1,
            'discount_amount' => $disc1,
            'total_amount' => $sub1 - $disc1,
            'paid_amount' => $sub1 - $disc1,
            'paid_at' => now()->subDays(3)->setHour(10)->setMinute(15),
        ]);

        // Visit 2: Kecantikan Member Lunas (yesterday)
        $v2 = Visit::create([
            'visit_code' => 'KJN-20261213-0001',
            'patient_id' => $patients[1]->id,
            'registered_by' => $resepsionis->id,
            'doctor_id' => $dokterEstetika->id,
            'type' => 'kecantikan',
            'beauty_customer_type' => 'member',
            'queue_number' => 1,
            'status' => 'selesai',
            'visited_at' => now()->subDay()->setHour(13),
        ]);
        Complaint::create([
            'visit_id' => $v2->id,
            'recorded_by' => $dokterEstetika->id,
            'complaint_text' => 'Kulit wajah kusam dan muncul flek ringan di area pipi.',
            'vital_signs' => ['jenis_kulit' => 'Kombinasi', 'sensitivitas' => 'Normal'],
            'diagnosis' => 'Hiperpigmentasi Ringan',
        ]);
        Treatment::create([
            'visit_id' => $v2->id,
            'performed_by' => $dokterEstetika->id,
            'action_name' => 'Facial Brightening + Diamond Peel',
            'description' => 'Pembersihan komedo, eksfoliasi diamond peel, dan masker pencerah',
            'fee' => 350000,
            'final_notes' => 'Hindari paparan sinar matahari langsung selama 48 jam dan gunakan sunscreen.',
        ]);
        $disc2 = $promo2->calculateDiscount(350000);
        Payment::create([
            'invoice_number' => 'INV-20261213-0001',
            'visit_id' => $v2->id,
            'promo_id' => $promo2->id,
            'cashier_id' => $resepsionis->id,
            'method' => 'member',
            'status' => 'lunas',
            'subtotal' => 350000,
            'discount_amount' => $disc2,
            'total_amount' => 350000 - $disc2,
            'paid_amount' => 350000 - $disc2,
            'paid_at' => now()->subDay()->setHour(14),
        ]);

        // Visit 3: Kecantikan Non Member dengan Piutang / Nyicil (2 days ago)
        $v3 = Visit::create([
            'visit_code' => 'KJN-20261212-0001',
            'patient_id' => $patients[2]->id,
            'registered_by' => $resepsionis->id,
            'doctor_id' => $dokterEstetika->id,
            'type' => 'kecantikan',
            'beauty_customer_type' => 'non_member',
            'queue_number' => 2,
            'status' => 'selesai',
            'visited_at' => now()->subDays(2)->setHour(15),
        ]);
        Complaint::create([
            'visit_id' => $v3->id,
            'recorded_by' => $dokterEstetika->id,
            'complaint_text' => 'Bekas jerawat dan pori-pori besar.',
            'diagnosis' => 'Acne Scar Ringan',
        ]);
        Treatment::create([
            'visit_id' => $v3->id,
            'performed_by' => $dokterEstetika->id,
            'action_name' => 'Laser Rejuvenation',
            'description' => 'Tindakan laser peremajaan kulit 1 sesi',
            'fee' => 600000,
            'final_notes' => 'Gunakan krim post-laser setiap malam selama 5 hari.',
        ]);
        $pay3 = Payment::create([
            'invoice_number' => 'INV-20261212-0001',
            'visit_id' => $v3->id,
            'cashier_id' => $resepsionis->id,
            'method' => 'piutang',
            'status' => 'nyicil',
            'subtotal' => 600000,
            'discount_amount' => 0,
            'total_amount' => 600000,
            'paid_amount' => 250000,
            'paid_at' => now()->subDays(2)->setHour(16),
            'notes' => 'DP awal Rp 250.000, sisa dicicil',
        ]);
        $rec3 = Receivable::create([
            'payment_id' => $pay3->id,
            'patient_id' => $patients[2]->id,
            'total_debt' => 600000,
            'remaining_debt' => 350000,
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => 'nyicil',
        ]);
        Installment::create([
            'receivable_id' => $rec3->id,
            'received_by' => $resepsionis->id,
            'amount' => 250000,
            'payment_method' => 'transfer',
            'paid_at' => now()->subDays(2)->setHour(16),
            'notes' => 'Pembayaran DP pertama',
        ]);

        // Visit 4: Today active queue (Umum)
        Visit::create([
            'visit_code' => 'KJN-'.now()->format('Ymd').'-0001',
            'patient_id' => $patients[4]->id,
            'registered_by' => $resepsionis->id,
            'doctor_id' => $dokterUmum->id,
            'type' => 'umum',
            'queue_number' => 1,
            'status' => 'antri',
            'visited_at' => now()->subMinutes(20),
        ]);

        // Sample Medicine Purchase (pembelian obat bebas hari ini)
        $mp = MedicinePurchase::create([
            'purchase_code' => 'POB-'.now()->format('Ymd').'-0001',
            'buyer_name' => 'Rudi Hartono',
            'buyer_phone' => '08129998877',
            'buyer_address' => 'Jl. Kemang Selatan No. 10',
            'buyer_id_number' => '3174051208900002',
            'served_by' => $apoteker->id,
            'total_amount' => 110000 + 28000,
            'purchased_at' => now()->subHours(2),
        ]);
        MedicinePurchaseItem::create([
            'medicine_purchase_id' => $mp->id,
            'medicine_id' => $medicines[21]->id, // Sunscreen 110.000
            'quantity' => 1,
            'unit_price' => $medicines[21]->price,
            'subtotal' => $medicines[21]->price,
        ]);
        MedicinePurchaseItem::create([
            'medicine_purchase_id' => $mp->id,
            'medicine_id' => $medicines[13]->id, // Betadine 28.000
            'quantity' => 1,
            'unit_price' => $medicines[13]->price,
            'subtotal' => $medicines[13]->price,
        ]);
        Payment::create([
            'invoice_number' => 'INV-'.now()->format('Ymd').'-0099',
            'medicine_purchase_id' => $mp->id,
            'cashier_id' => $apoteker->id,
            'method' => 'cash',
            'status' => 'lunas',
            'subtotal' => 138000,
            'discount_amount' => 0,
            'total_amount' => 138000,
            'paid_amount' => 138000,
            'paid_at' => now()->subHours(2),
        ]);
    }
}
