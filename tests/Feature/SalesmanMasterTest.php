<?php

use App\Livewire\Sales\SalesMaster\SalesMan;
use App\Models\Role;
use App\Models\Salesman as SalesmanModel;
use App\Models\SalesmanTarget;
use App\Models\User;
use Livewire\Livewire;

it('positions the create and edit salesman modal at the top like other forms', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(SalesMan::class)
        ->call('openCreate')
        ->assertSet('showModal', true)
        ->assertSeeHtml('items-start justify-center overflow-y-auto')
        ->assertSeeHtml('max-h-[calc(100dvh-2rem)]')
        ->assertSeeHtml('class="flex min-h-0 flex-1 flex-col"');

    $salesman = SalesmanModel::create(['code' => 'SM-EDIT', 'name' => 'Salesman Edit']);

    Livewire::test(SalesMan::class)
        ->call('openEdit', $salesman->id)
        ->assertSet('showModal', true)
        ->assertSee('Ubah Salesman')
        ->assertSeeHtml('items-start justify-center overflow-y-auto');
});

it('creates a salesman linked to an existing ERP account without changing the account', function () {
    $admin = User::factory()->create();
    $account = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi.sales@example.test']);
    $originalRoleId = $account->role_id;
    $originalPassword = $account->password;
    $this->actingAs($admin);

    Livewire::test(SalesMan::class)
        ->call('openCreate')
        ->assertSee('budi.sales@example.test')
        ->set('code', 'sm-001')
        ->set('userId', $account->id)
        ->assertSet('name', 'Budi Santoso')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    $salesman = SalesmanModel::sole();

    expect($salesman->code)->toBe('SM-001')
        ->and($salesman->user->is($account))->toBeTrue()
        ->and($account->fresh()->role_id)->toBe($originalRoleId)
        ->and($account->fresh()->password)->toBe($originalPassword)
        ->and($salesman->creator->is($admin))->toBeTrue()
        ->and(User::count())->toBe(2);
});

it('requires choosing an account', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(SalesMan::class)
        ->set('code', 'SM-001')
        ->set('name', 'Budi Santoso')
        ->call('save')
        ->assertHasErrors(['userId' => 'required']);

    expect(SalesmanModel::count())->toBe(0);
});

it('allows only one salesman per account', function () {
    $admin = User::factory()->create();
    $account = User::factory()->create(['email' => 'sales@example.test']);
    $trashedOwner = User::factory()->create(['email' => 'trashed.sales@example.test']);
    SalesmanModel::create(['code' => 'SM-001', 'name' => 'Salesman Pertama', 'user_id' => $account->id]);
    SalesmanModel::create(['code' => 'SM-OLD', 'name' => 'Salesman Lama', 'user_id' => $trashedOwner->id])->delete();
    $this->actingAs($admin);

    Livewire::test(SalesMan::class)
        ->call('openCreate')
        ->assertViewHas('availableAccounts', fn ($accounts) => $accounts->pluck('id')->sort()->values()->all() === [$admin->id])
        ->set('code', 'SM-002')
        ->set('name', 'Salesman Kedua')
        ->set('userId', $account->id)
        ->call('save')
        ->assertHasErrors(['userId' => 'unique'])
        ->set('userId', $trashedOwner->id)
        ->call('save')
        ->assertHasErrors(['userId' => 'unique']);

    expect(SalesmanModel::withTrashed()->count())->toBe(2);
});

it('updates soft deletes and restores a salesman', function () {
    $superAdminRole = Role::create(['name' => 'Super Admin', 'permissions' => ['*']]);
    $admin = User::factory()->for($superAdminRole)->create();
    $role = Role::create(['name' => 'Salesman', 'permissions' => ['dashboard']]);
    $account = User::factory()->for($role)->create([
        'name' => 'Nama Lama',
        'email' => 'salesman@example.test',
    ]);
    $oldPassword = $account->password;
    $salesman = SalesmanModel::create([
        'code' => 'SM-001',
        'name' => 'Nama Lama',
        'user_id' => $account->id,
    ]);
    $this->actingAs($admin);

    Livewire::test(SalesMan::class)
        ->call('openEdit', $salesman->id)
        ->assertSet('userId', $account->id)
        ->set('name', 'Nama Baru')
        ->call('save')
        ->assertHasNoErrors()
        ->call('confirmDelete', $salesman->id)
        ->call('delete');

    expect($salesman->fresh()->name)->toBe('Nama Baru')
        ->and($salesman->fresh()->trashed())->toBeTrue()
        ->and($account->fresh()->name)->toBe('Nama Lama')
        ->and($account->fresh()->email)->toBe('salesman@example.test')
        ->and($account->fresh()->password)->toBe($oldPassword)
        ->and($account->fresh()->trashed())->toBeTrue();

    Livewire::test(SalesMan::class)
        ->call('restore', $salesman->id)
        ->assertHasNoErrors();

    expect($salesman->fresh()->trashed())->toBeFalse()
        ->and($account->fresh()->trashed())->toBeFalse();
});

it('disables and enables the ERP login together with salesman status', function () {
    $admin = User::factory()->create();
    $role = Role::create(['name' => 'Salesman', 'permissions' => ['dashboard']]);
    $account = User::factory()->for($role)->create();
    $salesman = SalesmanModel::create([
        'code' => 'SM-001',
        'name' => 'Budi Santoso',
        'user_id' => $account->id,
    ]);
    $this->actingAs($admin);

    Livewire::test(SalesMan::class)
        ->call('openEdit', $salesman->id)
        ->set('isActive', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($salesman->fresh()->is_active)->toBeFalse()
        ->and($account->fresh()->trashed())->toBeTrue();

    Livewire::test(SalesMan::class)
        ->call('openEdit', $salesman->id)
        ->set('isActive', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($salesman->fresh()->is_active)->toBeTrue()
        ->and($account->fresh()->trashed())->toBeFalse();
});

it('renders the salesman master page for authenticated users', function () {
    $admin = User::factory()->superAdmin()->create();
    $role = Role::create(['name' => 'Salesman', 'permissions' => ['dashboard']]);
    $account = User::factory()->for($role)->create();
    SalesmanModel::create([
        'code' => 'SM-001',
        'name' => 'Budi Santoso',
        'user_id' => $account->id,
    ]);

    $this->actingAs($admin)
        ->get(route('sales.master.salesman'))
        ->assertOk()
        ->assertSee('Filter Salesman')
        ->assertSee('Buka aksi salesman')
        ->assertSee('Ubah')
        ->assertSee('Hapus');
});

it('creates updates and deletes one monthly target per salesman', function () {
    $admin = User::factory()->create();
    $salesman = SalesmanModel::create(['code' => 'SM-TARGET', 'name' => 'Salesman Target']);
    $this->actingAs($admin);

    $component = Livewire::test(SalesMan::class)
        ->set('targetMonth', '2026-09')
        ->call('openTarget', $salesman->id)
        ->assertSet('showTargetModal', true)
        ->set('targetAmount', 100000000)
        ->call('saveTarget')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success');

    expect(SalesmanTarget::sole()->target_month->toDateString())->toBe('2026-09-01')
        ->and(SalesmanTarget::sole()->target_amount)->toBe(100000000);

    $component->call('openTarget', $salesman->id)
        ->assertSet('targetAmount', 100000000)
        ->set('targetAmount', 125000000)
        ->call('saveTarget');

    expect(SalesmanTarget::count())->toBe(1)
        ->and(SalesmanTarget::sole()->target_amount)->toBe(125000000);

    $component->call('openTarget', $salesman->id)
        ->call('deleteTarget');

    expect(SalesmanTarget::count())->toBe(0);
});
