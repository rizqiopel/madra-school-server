<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\FinanceFund;
use App\Models\FinanceTransaction;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentFeeType;
use App\Models\StudentPayment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class FinanceService
{
    /**
     * @return list<array{id: int, code: string, name: string, type: string, opening_balance: float, income: float, expense: float, balance: float}>
     */
    public function fundSummaries(): array
    {
        $funds = FinanceFund::query()->where('is_active', true)->orderBy('id')->get();
        $totals = FinanceTransaction::query()
            ->selectRaw("fund_id, SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income, SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense")
            ->groupBy('fund_id')
            ->get()
            ->keyBy('fund_id');

        $rows = [];
        foreach ($funds as $fund) {
            $t = $totals->get($fund->id);
            $income = $t !== null ? (float) $t->getAttribute('total_income') : 0.0;
            $expense = $t !== null ? (float) $t->getAttribute('total_expense') : 0.0;
            $rows[] = [
                'id' => $fund->id,
                'code' => $fund->code,
                'name' => $fund->name,
                'type' => $fund->type,
                'opening_balance' => $fund->opening_balance,
                'income' => $income,
                'expense' => $expense,
                'balance' => $fund->opening_balance + $income - $expense,
            ];
        }

        return $rows;
    }

    /**
     * @return array{created: int, skipped: int}
     */
    public function generateClassBills(
        int $classId,
        StudentFeeType $feeType,
        string $billingMonth,
        string $title,
        float $amount,
        float $discountAmount,
        ?string $dueDate,
        ?User $actor,
    ): array {
        $activePeriod = AcademicPeriod::active();
        $studentIds = ClassEnrollment::query()
            ->where('class_id', $classId)
            ->pluck('student_id');

        $students = Student::query()
            ->where('status', 'aktif')
            ->whereIn('id', $studentIds)
            ->orderBy('nama')
            ->get(['id']);

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($students, $classId, $activePeriod, $feeType, $billingMonth, $title, $amount, $discountAmount, $dueDate, $actor, &$created, &$skipped): void {
            foreach ($students as $student) {
                $exists = StudentBill::query()
                    ->where('student_id', $student->id)
                    ->where('fee_type_id', $feeType->id)
                    ->where('billing_month', $billingMonth)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                $net = max(0.0, $amount - $discountAmount);

                StudentBill::query()->create([
                    'bill_number' => $this->nextBillNumber(),
                    'student_id' => $student->id,
                    'class_id' => $classId,
                    'academic_period_id' => $activePeriod?->id,
                    'fee_type_id' => $feeType->id,
                    'billing_month' => $billingMonth,
                    'title' => $title,
                    'amount' => $amount,
                    'discount_amount' => $discountAmount,
                    'paid_amount' => 0,
                    'due_date' => $dueDate,
                    'status' => $net <= 0 ? 'paid' : 'unpaid',
                    'created_by' => $actor?->id,
                ]);
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function recordPayment(
        StudentBill $bill,
        float $amount,
        string $paymentDate,
        string $method,
        ?string $note,
        ?User $receiver,
        bool $syncToCashbook = true,
    ): StudentPayment {
        return DB::transaction(function () use ($bill, $amount, $paymentDate, $method, $note, $receiver, $syncToCashbook): StudentPayment {
            $bill->loadMissing(['student', 'feeType']);
            $receiptNumber = $this->nextReceiptNumber();

            $financeTxId = null;
            if ($syncToCashbook) {
                $fundId = $bill->feeType->default_fund_id
                    ?? FinanceFund::query()->where('type', 'komite')->value('id')
                    ?? FinanceFund::query()->value('id');

                if (is_numeric($fundId)) {
                    $tx = FinanceTransaction::query()->create([
                        'fund_id' => (int) $fundId,
                        'academic_period_id' => $bill->academic_period_id,
                        'type' => 'income',
                        'category' => $bill->feeType->name,
                        'transaction_date' => $paymentDate,
                        'amount' => $amount,
                        'reference_number' => $receiptNumber,
                        'description' => "Pembayaran {$bill->title} — {$bill->student->nama}",
                        'created_by' => $receiver?->id,
                    ]);
                    $financeTxId = $tx->id;
                }
            }

            $payment = StudentPayment::query()->create([
                'receipt_number' => $receiptNumber,
                'bill_id' => $bill->id,
                'student_id' => $bill->student_id,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'method' => $method,
                'note' => $note,
                'finance_transaction_id' => $financeTxId,
                'received_by' => $receiver?->id,
            ]);

            $newPaid = $bill->paid_amount + $amount;
            $net = $bill->netAmount();
            $status = $newPaid >= $net ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

            $bill->update([
                'paid_amount' => $newPaid,
                'status' => $status,
            ]);

            return $payment;
        });
    }

    public function renderPaymentReceiptPdf(
        StudentPayment $payment,
        LetterheadService $letterhead,
        LetterTemplateService $templateService,
    ): string {
        $payment->loadMissing(['student', 'bill.schoolClass', 'bill.feeType', 'receiver']);
        $school = SchoolProfile::current();

        $html = view('pdf.payment-receipt', [
            'payment' => $payment,
            'school' => $school,
            'letterhead' => $letterhead->getConfig($school),
            'dateFormatted' => $templateService->formatIndonesianDate($payment->payment_date),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'Times-Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function exportCashbookXlsx(?int $fundId = null, ?string $month = null): string
    {
        $dir = storage_path('app/private/exports');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/buku_kas_'.now()->format('Ymd_His').'_'.uniqid().'.xlsx';

        $transactions = FinanceTransaction::query()
            ->when($fundId !== null && $fundId > 0, fn ($q) => $q->where('fund_id', $fundId))
            ->when($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1, function ($q) use ($month): void {
                $start = Carbon::parse($month.'-01')->startOfMonth()->toDateString();
                $end = Carbon::parse($month.'-01')->endOfMonth()->toDateString();
                $q->whereBetween('transaction_date', [$start, $end]);
            })
            ->with('fund:id,code,name')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'No',
            'Tanggal',
            'Sumber Dana',
            'Jenis',
            'Kategori',
            'No. Referensi',
            'Keterangan',
            'Pemasukan (Rp)',
            'Pengeluaran (Rp)',
        ]));

        foreach ($transactions as $idx => $tx) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                $tx->transaction_date->format('Y-m-d'),
                $tx->fund->name,
                $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                $tx->category,
                $tx->reference_number ?? '-',
                $tx->description,
                $tx->type === 'income' ? $tx->amount : 0,
                $tx->type === 'expense' ? $tx->amount : 0,
            ]));
        }

        $writer->close();

        return $path;
    }

    private function nextBillNumber(): string
    {
        $prefix = 'INV/'.now()->format('Ym').'/';
        $next = StudentBill::withTrashed()->where('bill_number', 'like', $prefix.'%')->count() + 1;
        while (StudentBill::withTrashed()->where('bill_number', $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
            $next++;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function nextReceiptNumber(): string
    {
        $prefix = 'KW/'.now()->format('Ym').'/';
        $next = StudentPayment::withTrashed()->where('receipt_number', 'like', $prefix.'%')->count() + 1;
        while (StudentPayment::withTrashed()->where('receipt_number', $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
            $next++;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
