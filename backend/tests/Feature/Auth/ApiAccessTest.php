<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Crm\Models\Customer;
use App\Domain\Crm\Models\Employee;
use App\Domain\Support\Models\Branch;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => seedRoles());

/** A signed-in user with the given role and an employee profile. */
function staffUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);
    Employee::factory()->create(['user_id' => $user->id]);

    return $user->refresh();
}

/** @return array<string, mixed> */
function salePayload(int $employeeId): array
{
    $branch = Branch::factory()->create();
    $product = Product::factory()->withStock($branch, 5)->create();

    return [
        'customer_id' => Customer::factory()->create()->id,
        'employee_id' => $employeeId,
        'branch_id' => $branch->id,
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ];
}

it('keeps a client without a staff role out of the staff API', function (string $path) {
    // The store feed token belongs to a user with no role.
    Sanctum::actingAs(User::factory()->create(), ['store:read']);

    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['customers', 'sales', 'products', 'crm/lost-customers', 'crm/assignments', 'kpi/dashboard']);

it('lets staff read the staff API', function (string $role) {
    Sanctum::actingAs(staffUser($role));

    $this->getJson('/api/v1/customers')->assertOk();
})->with(['admin', 'employee']);

it('stops an employee from recording a sale for someone else', function () {
    Sanctum::actingAs(staffUser('employee'));

    $this->postJson('/api/v1/sales', salePayload(Employee::factory()->create()->id))
        ->assertForbidden();

    $this->assertDatabaseCount('sales', 0);
});

it('lets an employee record a sale under their own profile', function () {
    $user = staffUser('employee');
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/sales', salePayload($user->employee->id))->assertCreated();
});

it('lets an admin record a sale for another employee', function () {
    Sanctum::actingAs(staffUser('admin'));

    $this->postJson('/api/v1/sales', salePayload(Employee::factory()->create()->id))
        ->assertCreated();
});

it('blocks login after five wrong passwords for one email', function () {
    $attempt = fn () => $this->postJson('/api/v1/login', [
        'email' => 'someone@example.com',
        'password' => 'wrong-password',
    ]);

    foreach (range(1, 5) as $ignored) {
        $attempt()->assertUnprocessable();
    }

    $attempt()->assertTooManyRequests();
});

it('blocks one address that tries many emails', function () {
    $attempt = fn (int $n) => $this->postJson('/api/v1/login', [
        'email' => "person{$n}@example.com",
        'password' => 'wrong-password',
    ]);

    foreach (range(1, 20) as $n) {
        $attempt($n)->assertUnprocessable();
    }

    $attempt(21)->assertTooManyRequests();
});

it('keeps the page size between 1 and 100', function (int $asked, int $given) {
    Sanctum::actingAs(staffUser('admin'));

    $this->getJson("/api/v1/customers?per_page={$asked}")
        ->assertOk()
        ->assertJsonPath('meta.per_page', $given);
})->with([[-1, 20], [0, 20], [50, 50], [5000, 100]]);
