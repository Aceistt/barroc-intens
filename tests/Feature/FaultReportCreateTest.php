<?php

namespace Tests\Feature;

use App\Livewire\FaultReports\Create;
use App\Models\Customer;
use App\Models\FaultReport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FaultReportCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWithRole(string $roleName): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $roleName]))->create();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('fault-reports.create'))->assertRedirect(route('login'));
    }

    public function test_sales_can_open_the_form_and_sees_customers(): void
    {
        Customer::factory()->create(['company_name' => 'Café Noord']);

        $this->actingAs($this->userWithRole('Sales'))
            ->get(route('fault-reports.create'))
            ->assertOk()
            ->assertSeeText('Storing registreren')
            ->assertSeeText('Café Noord');
    }

    #[DataProvider('forbiddenRoles')]
    public function test_other_roles_cannot_open_the_form(string $roleName): void
    {
        $this->actingAs($this->userWithRole($roleName))
            ->get(route('fault-reports.create'))
            ->assertForbidden();
    }

    /** @return array<string, array{string}> */
    public static function forbiddenRoles(): array
    {
        return [
            'admin' => ['Admin'],
            'finance' => ['Finance'],
            'inkoop' => ['Inkoop'],
            'maintenance' => ['Maintenance'],
            'planner' => ['Planner'],
        ];
    }

    public function test_sales_can_create_a_fault_report(): void
    {
        $sales = $this->userWithRole('Sales');
        $customer = Customer::factory()->create();

        Livewire::actingAs($sales)
            ->test(Create::class)
            ->set('customer_id', (string) $customer->id)
            ->set('machine', 'Barroc Espresso Pro')
            ->set('priority', 'urgent')
            ->set('description', 'Machine lekt water aan de onderkant.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('fault-reports.create'));

        $this->assertDatabaseHas('fault_reports', [
            'customer_id' => $customer->id,
            'user_id' => $sales->id,
            'machine' => 'Barroc Espresso Pro',
            'priority' => 'urgent',
            'status' => 'open',
            'description' => 'Machine lekt water aan de onderkant.',
        ]);
    }

    public function test_new_fault_report_is_visible_for_maintenance(): void
    {
        $customer = Customer::factory()->create(['company_name' => 'Hotel Zuid']);

        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', (string) $customer->id)
            ->set('description', 'Koffiemolen maakt een raar geluid.')
            ->call('save');

        $this->actingAs($this->userWithRole('Maintenance'))
            ->get(route('fault-reports.index'))
            ->assertOk()
            ->assertSeeText('Hotel Zuid')
            ->assertSeeText('Koffiemolen maakt een raar geluid.');
    }

    public function test_customer_and_description_are_required(): void
    {
        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', '')
            ->set('description', '')
            ->call('save')
            ->assertHasErrors(['customer_id' => 'required', 'description' => 'required']);

        $this->assertDatabaseCount('fault_reports', 0);
    }

    public function test_unknown_customer_is_rejected(): void
    {
        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', '999')
            ->set('description', 'Machine doet het helemaal niet meer.')
            ->call('save')
            ->assertHasErrors(['customer_id' => 'exists']);
    }

    public function test_invalid_priority_is_rejected(): void
    {
        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', (string) Customer::factory()->create()->id)
            ->set('priority', 'superdringend')
            ->set('description', 'Machine doet het helemaal niet meer.')
            ->call('save')
            ->assertHasErrors(['priority' => 'in']);
    }

    /** Minimale, maximale en te lange omschrijving (grenswaarden). */
    public function test_description_length_limits(): void
    {
        $customerId = (string) Customer::factory()->create()->id;

        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', $customerId)
            ->set('description', str_repeat('a', 9))
            ->call('save')
            ->assertHasErrors(['description' => 'min'])
            ->set('description', str_repeat('a', 2001))
            ->call('save')
            ->assertHasErrors(['description' => 'max'])
            ->set('description', str_repeat('a', 2000))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('fault_reports', 1);
    }

    public function test_sales_sidebar_links_to_the_form(): void
    {
        $this->actingAs($this->userWithRole('Sales'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('fault-reports.create'));
    }

    public function test_new_fault_report_always_starts_as_open(): void
    {
        Livewire::actingAs($this->userWithRole('Sales'))
            ->test(Create::class)
            ->set('customer_id', (string) Customer::factory()->create()->id)
            ->set('description', 'Display van de machine blijft zwart.')
            ->call('save');

        $this->assertSame('open', FaultReport::sole()->status);
    }
}
