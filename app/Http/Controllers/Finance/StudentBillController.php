<?php

namespace App\Http\Controllers\Finance;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FinanceFund;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentFeeType;
use App\Models\StudentPayment;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FinanceService;
use App\Services\LetterheadService;
use App\Services\LetterTemplateService;
use Database\Seeders\FinanceDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class StudentBillController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly LetterheadService $letterhead,
        private readonly LetterTemplateService $templateService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! StudentFeeType::query()->exists()) {
            (new FinanceDefaultsSeeder)->run();
        }

        $user = $request->user();
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);
        $canManage = $this->canManage($user);
        $statusFilter = trim((string) $request->query('status', ''));
        $classFilter = $request->integer('class_id');

        $studentId = $isStudent ? Student::query()->where('user_id', $user->id)->value('id') : null;

        $bills = StudentBill::query()
            ->when($isStudent, fn ($q) => $q->where('student_id', is_numeric($studentId) ? (int) $studentId : -1))
            ->when(! $isStudent && $classFilter > 0, fn ($q) => $q->where('class_id', $classFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->with([
                'student:id,nama,nism,nisn',
                'schoolClass:id,nama',
                'feeType:id,code,name',
                'payments:id,bill_id,receipt_number,payment_date,amount,method',
            ])
            ->orderByRaw("CASE status WHEN 'unpaid' THEN 0 WHEN 'partial' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->limit(250)
            ->get()
            ->map(fn (StudentBill $b): array => [
                'id' => $b->id,
                'bill_number' => $b->bill_number,
                'student_name' => $b->student->nama,
                'student_identifier' => $b->student->nism ?: $b->student->nisn,
                'class_name' => $b->schoolClass->nama ?? '—',
                'fee_type_name' => $b->feeType->name,
                'billing_month' => $b->billing_month,
                'title' => $b->title,
                'amount' => $b->amount,
                'discount_amount' => $b->discount_amount,
                'net_amount' => $b->netAmount(),
                'paid_amount' => $b->paid_amount,
                'remaining_amount' => $b->remainingAmount(),
                'due_date' => $b->due_date?->format('Y-m-d'),
                'status' => $b->status,
                'payments' => $b->payments->map(fn (StudentPayment $p): array => [
                    'id' => $p->id,
                    'receipt_number' => $p->receipt_number,
                    'payment_date' => $p->payment_date->format('Y-m-d'),
                    'amount' => $p->amount,
                    'method' => $p->method,
                ])->values()->all(),
            ]);

        $activePeriod = AcademicPeriod::active();

        return Inertia::render('finance/bills/index', [
            'bills' => $bills,
            'feeTypes' => StudentFeeType::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'default_amount', 'frequency']),
            'funds' => FinanceFund::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'classes' => SchoolClass::query()
                ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get(['id', 'nama']),
            'filters' => [
                'status' => $statusFilter,
                'class_id' => $classFilter ?: null,
            ],
            'canManage' => $canManage,
            'isStudent' => $isStudent,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeFeeType(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:student_fee_types,code'],
            'name' => ['required', 'string', 'max:150'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'frequency' => ['required', 'in:monthly,once,annual'],
            'default_fund_id' => ['nullable', 'integer', 'exists:finance_funds,id'],
        ]);

        $ft = StudentFeeType::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'default_amount' => (float) $validated['default_amount'],
            'frequency' => $validated['frequency'],
            'default_fund_id' => $validated['default_fund_id'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', "Jenis tagihan \"{$ft->name}\" berhasil ditambahkan.");
    }

    public function generateBulk(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'fee_type_id' => ['required', 'integer', 'exists:student_fee_types,id'],
            'billing_month' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);

        $feeType = StudentFeeType::query()->findOrFail((int) $validated['fee_type_id']);
        $result = $this->financeService->generateClassBills(
            classId: (int) $validated['class_id'],
            feeType: $feeType,
            billingMonth: trim($validated['billing_month']),
            title: trim($validated['title']),
            amount: (float) $validated['amount'],
            discountAmount: (float) ($validated['discount_amount'] ?? 0),
            dueDate: $validated['due_date'] ?? null,
            actor: $request->user(),
        );

        $this->audit->record('create', 'finance', null, null, [
            'action' => 'generate_bulk_bills',
            'class_id' => $validated['class_id'],
            'created' => $result['created'],
            'skipped' => $result['skipped'],
        ]);

        return back()->with('status', "Berhasil membuat {$result['created']} tagihan siswa (dilewati karena sudah ada: {$result['skipped']}).");
    }

    public function recordPayment(Request $request, StudentBill $bill): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:tunai,transfer'],
            'note' => ['nullable', 'string', 'max:255'],
            'sync_to_cashbook' => ['boolean'],
        ]);

        $payment = $this->financeService->recordPayment(
            bill: $bill,
            amount: (float) $validated['amount'],
            paymentDate: $validated['payment_date'],
            method: $validated['method'],
            note: $validated['note'] ?? null,
            receiver: $request->user(),
            syncToCashbook: (bool) ($validated['sync_to_cashbook'] ?? true),
        );

        $this->audit->record('create', 'finance', $payment, null, [
            'receipt_number' => $payment->receipt_number,
            'bill_id' => $bill->id,
            'amount' => $payment->amount,
        ]);

        return back()->with('status', "Pembayaran {$payment->receipt_number} berhasil dicatat.");
    }

    public function receiptPdf(Request $request, StudentPayment $payment): HttpResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        if ($user->hasRole(UserRole::Siswa)) {
            $studentId = Student::query()->where('user_id', $user->id)->value('id');
            if (! is_numeric($studentId) || $payment->student_id !== (int) $studentId) {
                abort(403);
            }
        }

        $bytes = $this->financeService->renderPaymentReceiptPdf($payment, $this->letterhead, $this->templateService);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="kuitansi-'.$payment->id.'.pdf"',
        ]);
    }

    public function destroyBill(Request $request, StudentBill $bill): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $bill->delete();

        return back()->with('status', 'Tagihan siswa telah dihapus.');
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Treasurer,
        ]);
    }

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Hanya Bendahara atau Super Admin yang dapat mengelola tagihan & pembayaran.');
        }
    }
}
