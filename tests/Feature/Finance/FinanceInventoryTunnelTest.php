<?php

namespace Tests\Feature\Finance;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\FinanceFund;
use App\Models\FinanceTransaction;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentFeeType;
use App\Models\StudentPayment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CloudflareTunnelService;
use Database\Seeders\FinanceDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceInventoryTunnelTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(UserRole $role): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_finance_defaults_seeder_is_idempotent(): void
    {
        $seeder = new FinanceDefaultsSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertSame(3, FinanceFund::query()->count());
        $this->assertSame(3, StudentFeeType::query()->count());
    }

    public function test_treasurer_can_manage_cashbook_and_export_xlsx(): void
    {
        (new FinanceDefaultsSeeder)->run();
        $treasurer = $this->createUserWithRole(UserRole::Treasurer);
        $siswa = $this->createUserWithRole(UserRole::Siswa);
        $bosFund = FinanceFund::query()->where('code', 'BOS')->firstOrFail();

        $this->actingAs($siswa)
            ->get('/finance/cashbook')
            ->assertForbidden();

        $this->actingAs($treasurer)
            ->get('/finance/cashbook')
            ->assertOk();

        $this->actingAs($treasurer)
            ->post('/finance/cashbook/transactions', [
                'fund_id' => $bosFund->id,
                'type' => 'income',
                'transaction_date' => '2026-10-01',
                'category' => 'Dana BOS Tahap 1',
                'amount' => 15000000,
                'reference_number' => 'BOS-2026-01',
                'description' => 'Pencairan BOS Semester Ganjil',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($treasurer)
            ->post('/finance/cashbook/transactions', [
                'fund_id' => $bosFund->id,
                'type' => 'expense',
                'transaction_date' => '2026-10-05',
                'category' => 'ATK & Bahan Habis Pakai',
                'amount' => 2500000,
                'description' => 'Pembelian kertas dan spidol',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, FinanceTransaction::query()->count());

        $exportResponse = $this->actingAs($treasurer)
            ->get('/finance/cashbook/export?fund_id='.$bosFund->id);

        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('content-type')
        );
    }

    public function test_bulk_bill_generation_payment_cashbook_sync_and_receipt_pdf(): void
    {
        (new FinanceDefaultsSeeder)->run();
        $treasurer = $this->createUserWithRole(UserRole::Treasurer);

        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $class = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => 'VII-A',
            'tingkat' => 7,
        ]);

        $studentUser = $this->createUserWithRole(UserRole::Siswa);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nisn' => '0012345678',
            'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_period_id' => $period->id,
            'status' => 'aktif',
        ]);

        $sppType = StudentFeeType::query()->where('code', 'SPP')->firstOrFail();

        $this->actingAs($treasurer)
            ->post('/finance/bills/generate', [
                'class_id' => $class->id,
                'fee_type_id' => $sppType->id,
                'title' => 'SPP Oktober 2026',
                'amount' => 150000,
                'due_date' => '2026-10-10',
                'billing_month' => '2026-10',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $bill = StudentBill::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('unpaid', $bill->status);
        $this->assertSame(150000.0, (float) $bill->amount);

        // Cicilan pertama Rp 100.000
        $this->actingAs($treasurer)
            ->post("/finance/bills/{$bill->id}/pay", [
                'payment_date' => '2026-10-04',
                'amount' => 100000,
                'method' => 'tunai',
                'note' => 'Cicilan pertama',
                'sync_to_cashbook' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $bill->refresh();
        $this->assertSame('partial', $bill->status);
        $this->assertSame(100000.0, (float) $bill->paid_amount);

        // Pelunasan Rp 50.000
        $this->actingAs($treasurer)
            ->post("/finance/bills/{$bill->id}/pay", [
                'payment_date' => '2026-10-08',
                'amount' => 50000,
                'method' => 'transfer',
                'sync_to_cashbook' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $bill->refresh();
        $this->assertSame('paid', $bill->status);
        $this->assertSame(150000.0, (float) $bill->paid_amount);

        // Auto-sync ke buku kas (2 transaksi pemasukan)
        $this->assertSame(2, FinanceTransaction::query()->where('type', 'income')->count());

        $payment = StudentPayment::query()->latest('id')->firstOrFail();
        $pdfResponse = $this->actingAs($treasurer)
            ->get("/finance/payments/{$payment->id}/receipt");

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Siswa dapat mengakses halaman tagihan & kuitansi miliknya sendiri
        $this->actingAs($studentUser)
            ->get('/finance/bills')
            ->assertOk();
        $this->actingAs($studentUser)
            ->get("/finance/payments/{$payment->id}/receipt")
            ->assertOk();
    }

    public function test_staff_can_manage_inventory_loans_and_maintenances(): void
    {
        $tu = $this->createUserWithRole(UserRole::HeadOfAdministration);
        $siswa = $this->createUserWithRole(UserRole::Siswa);

        $this->actingAs($siswa)
            ->get('/inventory/items')
            ->assertForbidden();

        $this->actingAs($tu)
            ->post('/inventory/locations', [
                'code' => 'LAB-KOM',
                'name' => 'Lab Komputer 1',
                'building' => 'Gedung B',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $location = InventoryLocation::query()->where('code', 'LAB-KOM')->firstOrFail();

        $this->actingAs($tu)
            ->post('/inventory/items', [
                'location_id' => $location->id,
                'code' => 'INV-LCD-01',
                'name' => 'Proyektor Epson EB-X500',
                'category' => 'Elektronik',
                'quantity' => 2,
                'unit' => 'unit',
                'condition' => 'baik',
                'unit_value' => 6500000,
                'funding_source' => 'BOS',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item = InventoryItem::query()->where('code', 'INV-LCD-01')->firstOrFail();

        $this->actingAs($tu)
            ->post('/inventory/loans', [
                'item_id' => $item->id,
                'borrower_name' => 'Ustadz Rahman',
                'quantity' => 1,
                'borrowed_at' => '2026-10-05',
                'due_at' => '2026-10-07',
                'notes' => 'Presentasi Rapat Guru',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $loan = InventoryLoan::query()->where('item_id', $item->id)->firstOrFail();
        $this->assertSame('borrowed', $loan->status);

        $this->actingAs($tu)
            ->post("/inventory/loans/{$loan->id}/return")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $loan->refresh();
        $this->assertSame('returned', $loan->status);
        $this->assertNotNull($loan->returned_at);

        $this->actingAs($tu)
            ->post('/inventory/maintenances', [
                'item_id' => $item->id,
                'maintenance_date' => '2026-10-12',
                'description' => 'Pembersihan filter kipas & kalibrasi warna',
                'cost' => 250000,
                'vendor' => 'Servis Elektronik Berkah',
                'condition_after' => 'baik',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('baik', $item->condition);
    }

    public function test_admin_can_configure_cloudflare_tunnel_and_dashboard_shows_finance_summary(): void
    {
        (new FinanceDefaultsSeeder)->run();
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);
        $siswa = $this->createUserWithRole(UserRole::Siswa);

        $this->actingAs($admin)
            ->get('/system/server')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/system/server/tunnel/config', [
                'mode' => 'token',
                'token' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.test',
                'custom_url' => 'https://madra.sekolah.sch.id',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('token', SystemSetting::getValue(CloudflareTunnelService::SETTING_MODE));
        $this->assertSame('https://madra.sekolah.sch.id', SystemSetting::getValue(CloudflareTunnelService::SETTING_CUSTOM_URL));

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk();

        $this->actingAs($siswa)
            ->get('/dashboard')
            ->assertOk();
    }
}
