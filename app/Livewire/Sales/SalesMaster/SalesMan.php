<?php

namespace App\Livewire\Sales\SalesMaster;

use App\Models\SalesInvoice;
use App\Models\Salesman as SalesmanModel;
use App\Models\SalesmanFee;
use App\Models\SalesmanTarget;
use App\Models\User;
use App\Services\Sales\SalesmanFeeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SalesMan extends Component
{
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public bool $showTrashed = false;

    public ?int $salesmanId = null;

    public string $code = '';

    public string $name = '';

    public ?int $userId = null;

    public bool $isActive = true;

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public bool $showTargetModal = false;

    public ?int $deleteTargetId = null;

    public string $targetMonth = '';

    public ?int $targetSalesmanId = null;

    public string $targetSalesmanName = '';

    public int $targetAmount = 0;

    public bool $showFeeSettingModal = false;

    public string $defaultFeePercent = '0';

    public bool $showFeeDetailModal = false;

    public ?int $feeSalesmanId = null;

    public string $feeSalesmanName = '';

    /** @var array<int, array<string, mixed>> */
    public array $feeRows = [];

    public int $feeTotal = 0;

    public function mount(): void
    {
        $this->targetMonth = now()->format('Y-m');
    }

    protected function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('salesmen', 'code')->ignore($this->salesmanId)],
            'name' => ['required', 'string', 'max:255'],
            // Satu akun hanya boleh terhubung ke satu salesman (termasuk salesman yang terhapus).
            'userId' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where(
                    fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $this->currentAccountId()),
                )),
                Rule::unique('salesmen', 'user_id')->ignore($this->salesmanId),
            ],
            'isActive' => ['boolean'],
        ];
    }

    protected $messages = [
        'code.required' => 'Kode tenaga penjual wajib diisi.',
        'code.unique' => 'Kode tenaga penjual sudah digunakan.',
        'name.required' => 'Nama tenaga penjual wajib diisi.',
        'userId.required' => 'Akun login ERP wajib dipilih.',
        'userId.exists' => 'Akun login ERP tidak ditemukan atau sudah nonaktif.',
        'userId.unique' => 'Akun ini sudah terdaftar sebagai salesman lain.',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingShowTrashed(): void
    {
        $this->resetPage();
    }

    public function updatedTargetMonth(): void
    {
        $this->resetPage();
    }

    public function updatedUserId(): void
    {
        if ($this->userId && trim($this->name) === '') {
            $this->name = (string) User::withTrashed()->whereKey($this->userId)->value('name');
        }
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['code', 'name', 'created_at'], true)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $salesman = SalesmanModel::with('user')->findOrFail($id);

        $this->salesmanId = $salesman->id;
        $this->code = $salesman->code;
        $this->name = $salesman->name;
        $this->userId = $salesman->user_id;
        $this->isActive = $salesman->is_active;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function openTarget(int $id): void
    {
        $this->validate(['targetMonth' => ['required', 'date_format:Y-m']]);

        $salesman = SalesmanModel::findOrFail($id);
        $target = SalesmanTarget::query()
            ->where('salesman_id', $salesman->id)
            ->whereDate('target_month', $this->targetMonth.'-01')
            ->first();

        $this->targetSalesmanId = $salesman->id;
        $this->targetSalesmanName = $salesman->name;
        $this->targetAmount = (int) ($target?->target_amount ?? 0);
        $this->resetErrorBag('targetAmount');
        $this->showTargetModal = true;
    }

    public function saveTarget(): void
    {
        $this->validate([
            'targetMonth' => ['required', 'date_format:Y-m'],
            'targetSalesmanId' => ['required', 'integer', 'exists:salesmen,id'],
            'targetAmount' => ['required', 'integer', 'min:1'],
        ], [
            'targetAmount.required' => 'Nominal target wajib diisi.',
            'targetAmount.min' => 'Nominal target harus lebih dari Rp 0.',
        ]);

        $target = SalesmanTarget::query()
            ->where('salesman_id', $this->targetSalesmanId)
            ->whereDate('target_month', $this->targetMonth.'-01')
            ->first() ?? new SalesmanTarget([
                'salesman_id' => $this->targetSalesmanId,
                'target_month' => $this->targetMonth.'-01',
            ]);
        $target->target_amount = $this->targetAmount;
        $target->updated_by = Auth::id();
        $target->created_by ??= Auth::id();
        $target->save();

        $this->showTargetModal = false;
        $this->dispatch('toast', message: 'Target bulanan salesman berhasil disimpan.', type: 'success');
    }

    public function deleteTarget(): void
    {
        if (! $this->targetSalesmanId) {
            return;
        }

        SalesmanTarget::query()
            ->where('salesman_id', $this->targetSalesmanId)
            ->whereDate('target_month', $this->targetMonth.'-01')
            ->delete();

        $this->showTargetModal = false;
        $this->dispatch('toast', message: 'Target bulanan salesman berhasil dihapus.', type: 'success');
    }

    public function openFeeSetting(): void
    {
        $this->defaultFeePercent = number_format(app(SalesmanFeeService::class)->defaultPercent(), 2, '.', '');
        $this->resetErrorBag('defaultFeePercent');
        $this->showFeeSettingModal = true;
    }

    public function saveFeeSetting(): void
    {
        $this->validate(
            ['defaultFeePercent' => ['required', 'numeric', 'min:0', 'max:100']],
            ['defaultFeePercent.required' => 'Persentase fee wajib diisi.', 'defaultFeePercent.max' => 'Maksimal 100%.'],
        );

        app(SalesmanFeeService::class)->setDefaultPercent((float) $this->defaultFeePercent, Auth::id());

        $this->showFeeSettingModal = false;
        $this->dispatch('toast', message: 'Fee default perekrutan customer berhasil disimpan.', type: 'success');
    }

    public function openFeeDetail(int $id): void
    {
        $salesman = SalesmanModel::withTrashed()->findOrFail($id);
        [$start, $end] = $this->targetPeriod();

        $rows = SalesmanFee::query()
            ->with(['customer', 'salesInvoice'])
            ->where('salesman_id', $salesman->id)
            ->whereBetween('invoice_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('invoice_date')
            ->get();

        $this->feeSalesmanId = $salesman->id;
        $this->feeSalesmanName = $salesman->name;
        $this->feeRows = $rows->map(fn (SalesmanFee $fee) => [
            'date' => $fee->invoice_date->format('d/m/Y'),
            'invoice_no' => $fee->salesInvoice?->invoice_no ?? '-',
            'customer' => $fee->customer?->name ?? '-',
            'base_amount' => $fee->base_amount,
            'fee_percent' => (float) $fee->fee_percent,
            'fee_amount' => $fee->fee_amount,
        ])->all();
        $this->feeTotal = (int) $rows->sum('fee_amount');
        $this->showFeeDetailModal = true;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function targetPeriod(): array
    {
        $period = preg_match('/^\d{4}-\d{2}$/', $this->targetMonth)
            ? Carbon::createFromFormat('Y-m', $this->targetMonth)->startOfMonth()
            : now()->startOfMonth();

        return [$period, $period->copy()->endOfMonth()];
    }

    public function save(): void
    {
        $this->code = strtoupper(trim($this->code));
        $this->name = trim($this->name);
        $this->validate();

        $message = DB::transaction(function (): string {
            $user = User::withTrashed()->findOrFail($this->userId);

            if ($this->isActive) {
                $user->restore();
            } elseif (! $user->trashed()) {
                $user->delete();
            }

            $data = [
                'code' => $this->code,
                'name' => $this->name,
                'user_id' => $user->id,
                'is_active' => $this->isActive,
            ];

            if ($this->salesmanId) {
                $salesman = SalesmanModel::findOrFail($this->salesmanId);

                // Diaktifkan kembali: reset hitungan inaktivitas agar tidak langsung dinonaktifkan lagi.
                if ($this->isActive && ! $salesman->is_active) {
                    $data['activity_checkpoint_at'] = now();
                    $data['inactivity_warned_at'] = null;
                    $data['deactivated_at'] = null;
                }

                $salesman->update($data);

                return 'Salesman berhasil diperbarui.';
            }

            $data['created_by'] = Auth::id();
            $data['activity_checkpoint_at'] = now();
            SalesmanModel::create($data);

            return 'Salesman berhasil ditambahkan.';
        });

        $this->showModal = false;
        $this->resetForm();
        $this->dispatch('toast', message: $message, type: 'success');
    }

    public function confirmDelete(int $id): void
    {
        SalesmanModel::findOrFail($id);
        $this->deleteTargetId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            $this->dispatch('toast', message: 'Hanya Super Admin yang dapat menghapus data.', type: 'error');

            return;
        }

        if ($this->deleteTargetId === null) {
            return;
        }

        DB::transaction(function () {
            $salesman = SalesmanModel::with('user')->findOrFail($this->deleteTargetId);
            $salesman->user?->delete();
            $salesman->delete();
        });
        $this->showDeleteModal = false;
        $this->deleteTargetId = null;
        $this->dispatch('toast', message: 'Salesman berhasil dihapus.', type: 'success');
    }

    public function restore(int $id): void
    {
        DB::transaction(function () use ($id) {
            $salesman = SalesmanModel::onlyTrashed()->with('user')->findOrFail($id);

            if ($salesman->is_active) {
                $salesman->user?->restore();
            }

            $salesman->restore();
        });

        $this->dispatch('toast', message: 'Salesman dan akun loginnya berhasil dipulihkan.', type: 'success');
    }

    private function resetForm(): void
    {
        $this->reset([
            'salesmanId',
            'code',
            'name',
            'userId',
        ]);
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function resetFilters(): void
    {
        $this->reset(['search']);
        $this->resetPage();
    }

    public function render()
    {
        [$period, $periodEnd] = $this->targetPeriod();

        $salesmen = SalesmanModel::query()
            ->with([
                'user',
                'creator',
                'monthlyTargets' => fn ($query) => $query->whereDate('target_month', $period->toDateString()),
            ])
            ->withSum([
                'salesOrders as monthly_sales_total' => fn ($query) => $query->whereHas(
                    'salesInvoice',
                    fn (Builder $invoice) => $invoice
                        ->whereIn('status', SalesInvoice::POSTED_STATUSES)
                        ->whereBetween('invoice_date', [$period->toDateString(), $periodEnd->toDateString()]),
                ),
            ], 'grand_total')
            ->withSum([
                'fees as monthly_fee_total' => fn ($query) => $query->whereBetween('invoice_date', [$period->toDateString(), $periodEnd->toDateString()]),
            ], 'fee_amount')
            ->withCount('acquiredCustomers')
            ->when($this->showTrashed, fn (Builder $query) => $query->withTrashed())
            ->when($this->search !== '', function (Builder $query) {
                $query->where(function (Builder $query) {
                    $query->where('code', 'like', '%'.$this->search.'%')
                        ->orWhere('name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', '%'.$this->search.'%'));
                });
            })
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.sales.sales-master.sales-man', [
            'salesmen' => $salesmen,
            'availableAccounts' => $this->showModal ? $this->availableAccounts() : collect(),
            'currentDefaultFeePercent' => app(SalesmanFeeService::class)->defaultPercent(),
        ]);
    }

    /**
     * Akun yang bisa dipilih: akun aktif yang belum terhubung ke salesman mana pun,
     * ditambah akun milik salesman yang sedang diubah.
     */
    private function availableAccounts()
    {
        return User::withTrashed()
            ->where(fn ($query) => $this->whereSelectableAccount($query))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'deleted_at']);
    }

    private function currentAccountId(): ?int
    {
        return $this->salesmanId
            ? SalesmanModel::withTrashed()->whereKey($this->salesmanId)->value('user_id')
            : null;
    }

    private function whereSelectableAccount($query)
    {
        $currentUserId = $this->currentAccountId();

        return $query->where(function ($query) use ($currentUserId) {
            $query->whereNull('deleted_at')
                ->whereNotIn('id', SalesmanModel::withTrashed()->whereNotNull('user_id')->select('user_id'));

            if ($currentUserId) {
                $query->orWhere('id', $currentUserId);
            }
        });
    }
}
