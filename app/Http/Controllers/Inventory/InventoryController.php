<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Models\InventoryMaintenance;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\FinanceDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! InventoryLocation::query()->exists()) {
            (new FinanceDefaultsSeeder)->run();
        }

        $locationFilter = $request->integer('location_id');

        $items = InventoryItem::query()
            ->when($locationFilter > 0, fn ($q) => $q->where('location_id', $locationFilter))
            ->with('location:id,code,name')
            ->orderBy('name')
            ->get()
            ->map(fn (InventoryItem $i): array => [
                'id' => $i->id,
                'code' => $i->code,
                'name' => $i->name,
                'category' => $i->category,
                'location_id' => $i->location_id,
                'location_name' => $i->location->name ?? '—',
                'quantity' => $i->quantity,
                'unit' => $i->unit,
                'condition' => $i->condition,
                'acquisition_year' => $i->acquisition_year,
                'funding_source' => $i->funding_source,
                'unit_value' => $i->unit_value,
                'notes' => $i->notes,
            ]);

        $loans = InventoryLoan::query()
            ->with('item:id,code,name')
            ->orderByRaw("CASE status WHEN 'borrowed' THEN 0 ELSE 1 END")
            ->orderByDesc('borrowed_at')
            ->limit(100)
            ->get()
            ->map(fn (InventoryLoan $l): array => [
                'id' => $l->id,
                'item_id' => $l->item_id,
                'item_name' => $l->item->name,
                'item_code' => $l->item->code,
                'borrower_name' => $l->borrower_name,
                'quantity' => $l->quantity,
                'borrowed_at' => $l->borrowed_at->format('Y-m-d'),
                'due_at' => $l->due_at?->format('Y-m-d'),
                'returned_at' => $l->returned_at?->format('Y-m-d'),
                'status' => $l->status,
                'notes' => $l->notes,
            ]);

        $maintenances = InventoryMaintenance::query()
            ->with('item:id,code,name')
            ->orderByDesc('maintenance_date')
            ->limit(100)
            ->get()
            ->map(fn (InventoryMaintenance $m): array => [
                'id' => $m->id,
                'item_name' => $m->item->name,
                'maintenance_date' => $m->maintenance_date->format('Y-m-d'),
                'description' => $m->description,
                'cost' => $m->cost,
                'vendor' => $m->vendor,
                'condition_after' => $m->condition_after,
            ]);

        return Inertia::render('inventory/items/index', [
            'items' => $items,
            'locations' => InventoryLocation::query()->orderBy('name')->get(['id', 'code', 'name', 'building']),
            'loans' => $loans,
            'maintenances' => $maintenances,
            'selectedLocationId' => $locationFilter ?: null,
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:inventory_locations,code'],
            'name' => ['required', 'string', 'max:150'],
            'building' => ['nullable', 'string', 'max:100'],
        ]);

        InventoryLocation::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'building' => $validated['building'] ?? null,
        ]);

        return back()->with('status', 'Lokasi ruangan baru berhasil ditambahkan.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:inventory_items,code'],
            'name' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:80'],
            'location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', 'max:30'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'acquisition_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'funding_source' => ['nullable', 'string', 'max:80'],
            'unit_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = InventoryItem::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'location_id' => $validated['location_id'] ?? null,
            'quantity' => (int) $validated['quantity'],
            'unit' => trim($validated['unit']),
            'condition' => $validated['condition'],
            'acquisition_year' => $validated['acquisition_year'] ?? null,
            'funding_source' => $validated['funding_source'] ?? null,
            'unit_value' => (float) ($validated['unit_value'] ?? 0),
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->audit->record('create', 'inventory', $item, null, $item->only(['code', 'name', 'quantity', 'condition']));

        return back()->with('status', "Barang inventaris \"{$item->name}\" berhasil dicatat.");
    }

    public function destroyItem(Request $request, InventoryItem $item): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $name = $item->name;
        $this->audit->record('delete', 'inventory', $item, ['code' => $item->code, 'name' => $name], null);
        $item->delete();

        return back()->with('status', "Barang \"{$name}\" telah dihapus.");
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'borrower_name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1'],
            'borrowed_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:borrowed_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        InventoryLoan::query()->create([
            'item_id' => (int) $validated['item_id'],
            'borrower_name' => trim($validated['borrower_name']),
            'quantity' => (int) $validated['quantity'],
            'borrowed_at' => $validated['borrowed_at'],
            'due_at' => $validated['due_at'] ?? null,
            'status' => 'borrowed',
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()?->id,
        ]);

        return back()->with('status', 'Peminjaman barang berhasil dicatat.');
    }

    public function returnLoan(Request $request, InventoryLoan $loan): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $loan->update([
            'status' => 'returned',
            'returned_at' => now()->toDateString(),
        ]);

        return back()->with('status', 'Barang pinjaman telah ditandai dikembalikan.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'maintenance_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'condition_after' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
        ]);

        $item = InventoryItem::query()->findOrFail((int) $validated['item_id']);

        InventoryMaintenance::query()->create([
            'item_id' => $item->id,
            'maintenance_date' => $validated['maintenance_date'],
            'description' => trim($validated['description']),
            'cost' => (float) ($validated['cost'] ?? 0),
            'vendor' => $validated['vendor'] ?? null,
            'condition_after' => $validated['condition_after'],
            'recorded_by' => $request->user()?->id,
        ]);

        $item->update(['condition' => $validated['condition_after']]);

        return back()->with('status', 'Log pemeliharaan berhasil dicatat & kondisi barang diperbarui.');
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola inventaris sarpras.');
        }
    }
}
