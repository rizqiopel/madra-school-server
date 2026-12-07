<?php

namespace App\Http\Controllers\Finance;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FinanceFund;
use App\Models\FinanceTransaction;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FinanceService;
use Database\Seeders\FinanceDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CashbookController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! FinanceFund::query()->exists()) {
            (new FinanceDefaultsSeeder)->run();
        }

        $fundId = $request->integer('fund_id');
        $typeFilter = trim((string) $request->query('type', ''));
        $monthFilter = trim((string) $request->query('month', ''));

        $transactions = FinanceTransaction::query()
            ->when($fundId > 0, fn ($q) => $q->where('fund_id', $fundId))
            ->when(in_array($typeFilter, ['income', 'expense'], true), fn ($q) => $q->where('type', $typeFilter))
            ->when(preg_match('/^\d{4}-\d{2}$/', $monthFilter) === 1, function ($q) use ($monthFilter): void {
                $q->where('transaction_date', 'like', $monthFilter.'%');
            })
            ->with(['fund:id,code,name', 'creator:id,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (FinanceTransaction $tx): array => [
                'id' => $tx->id,
                'fund_id' => $tx->fund_id,
                'fund_name' => $tx->fund->name,
                'type' => $tx->type,
                'category' => $tx->category,
                'transaction_date' => $tx->transaction_date->format('Y-m-d'),
                'amount' => $tx->amount,
                'reference_number' => $tx->reference_number,
                'description' => $tx->description,
                'has_receipt' => $tx->receipt_path !== null,
                'receipt_name' => $tx->receipt_name,
                'creator_name' => $tx->creator->name ?? '—',
            ]);

        return Inertia::render('finance/cashbook/index', [
            'funds' => $this->financeService->fundSummaries(),
            'transactions' => $transactions,
            'filters' => [
                'fund_id' => $fundId ?: null,
                'type' => $typeFilter,
                'month' => $monthFilter,
            ],
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeFund(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:finance_funds,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:bos,komite,spp,operasional,infaq'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $fund = FinanceFund::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'opening_balance' => (float) $validated['opening_balance'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $this->audit->record('create', 'finance', $fund, null, $fund->only(['code', 'name', 'opening_balance']));

        return back()->with('status', "Sumber dana \"{$fund->name}\" berhasil ditambahkan.");
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'fund_id' => ['required', 'integer', 'exists:finance_funds,id'],
            'type' => ['required', 'in:income,expense'],
            'category' => ['required', 'string', 'max:100'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $receiptPath = null;
        $receiptName = null;
        $uploaded = $request->file('receipt');
        if ($uploaded !== null) {
            $dir = storage_path('app/private/uploads/finance/receipts');
            File::ensureDirectoryExists($dir);
            $receiptName = $uploaded->getClientOriginalName();
            $stored = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
            $uploaded->move($dir, $stored);
            $receiptPath = 'uploads/finance/receipts/'.$stored;
        }

        $activePeriod = AcademicPeriod::active();

        $tx = FinanceTransaction::query()->create([
            'fund_id' => (int) $validated['fund_id'],
            'academic_period_id' => $activePeriod?->id,
            'type' => $validated['type'],
            'category' => trim($validated['category']),
            'transaction_date' => $validated['transaction_date'],
            'amount' => (float) $validated['amount'],
            'reference_number' => $validated['reference_number'] ?? null,
            'description' => trim($validated['description']),
            'receipt_path' => $receiptPath,
            'receipt_name' => $receiptName,
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'finance', $tx, null, $tx->only(['fund_id', 'type', 'category', 'amount']));

        return back()->with('status', 'Transaksi kas berhasil dicatat.');
    }

    public function downloadReceipt(FinanceTransaction $transaction): BinaryFileResponse
    {
        if ($transaction->receipt_path === null) {
            abort(404);
        }

        $fullPath = storage_path('app/private/'.$transaction->receipt_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $transaction->receipt_name ?? basename($fullPath));
    }

    public function destroyTransaction(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $this->audit->record('delete', 'finance', $transaction, $transaction->only(['type', 'category', 'amount', 'description']), null);
        $transaction->delete();

        return back()->with('status', 'Transaksi kas telah dihapus.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $fundId = $request->integer('fund_id') ?: null;
        $month = trim((string) $request->query('month', '')) ?: null;

        $path = $this->financeService->exportCashbookXlsx($fundId, $month);

        return response()->download($path, 'buku-kas-madrasah.xlsx')->deleteFileAfterSend(true);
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
            abort(403, 'Hanya Bendahara atau Super Admin yang dapat mengelola transaksi kas.');
        }
    }
}
