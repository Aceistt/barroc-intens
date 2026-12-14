<?php

namespace App\Livewire\FaultReports;

use App\Models\Customer;
use App\Models\FaultReport;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Storing registreren')]
class Create extends Component
{
    public string $customer_id = '';

    public string $machine = '';

    public string $priority = 'normaal';

    public string $description = '';

    public function mount(): void
    {
        $this->authorize('create', FaultReport::class);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'machine' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', Rule::in(array_keys(FaultReport::PRIORITIES))],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'customer_id.required' => 'Kies een klant.',
            'customer_id.exists' => 'Deze klant bestaat niet.',
            'priority.required' => 'Kies een prioriteit.',
            'priority.in' => 'Kies een geldige prioriteit.',
            'description.required' => 'Vul een omschrijving van de storing in.',
            'description.min' => 'De omschrijving moet minimaal :min tekens zijn.',
            'description.max' => 'De omschrijving mag maximaal :max tekens zijn.',
            'machine.max' => 'De machine mag maximaal :max tekens zijn.',
        ];
    }

    public function save(): void
    {
        $this->authorize('create', FaultReport::class);

        $validated = $this->validate();

        $faultReport = FaultReport::create([
            'customer_id' => (int) $validated['customer_id'],
            'user_id' => auth()->id(),
            'machine' => trim($validated['machine'] ?? '') ?: null,
            'description' => trim($validated['description']),
            'priority' => $validated['priority'],
            'status' => 'open',
        ]);

        session()->flash('status', "Storing {$faultReport->number()} is aangemaakt en staat klaar voor Maintenance.");

        $this->redirectRoute('fault-reports.create', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.fault-reports.create', [
            'customers' => Customer::query()->orderBy('company_name')->get(['id', 'company_name', 'city']),
        ]);
    }
}
