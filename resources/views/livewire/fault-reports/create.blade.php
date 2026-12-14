<section class="w-full space-y-6">
    <div>
        <nav class="text-sm text-slate-500" aria-label="Kruimelpad">
            {{ __('Sales') }} <span class="mx-2">/</span> <span class="text-slate-900">{{ __('Storing registreren') }}</span>
        </nav>
        <flux:heading size="xl" level="1" class="mt-3">{{ __('Storing registreren') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Leg een storing vast voor de planner en monteur.') }}</flux:text>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
            <flux:heading size="lg" level="2">{{ __('Gegevens invoeren') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:select wire:model="customer_id" :label="__('Klant')" required>
                    <flux:select.option value="">{{ __('Kies een klant...') }}</flux:select.option>
                    @foreach ($customers as $customer)
                        <flux:select.option :value="$customer->id">
                            {{ $customer->company_name }}{{ $customer->city ? ' – '.$customer->city : '' }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="machine" :label="__('Machine')" :placeholder="__('Bijv. Barroc Espresso Pro')" maxlength="255" />

                <flux:select wire:model="priority" :label="__('Prioriteit')" required>
                    @foreach (\App\Models\FaultReport::PRIORITIES as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input :label="__('Status')" :value="__('Open')" disabled />
            </div>

            <flux:textarea wire:model="description" :label="__('Omschrijving van de storing')" :placeholder="__('Wat is er aan de hand? Wanneer begon het defect?')" rows="5" maxlength="2000" required />

            <div class="flex flex-wrap gap-3">
                <flux:button type="submit" variant="primary">{{ __('Storing opslaan') }}</flux:button>
                <flux:button :href="route('dashboard')" wire:navigate>{{ __('Annuleren') }}</flux:button>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                <flux:heading size="lg" level="2">{{ __('Meldingsinformatie') }}</flux:heading>
                <ul class="mt-3 space-y-2">
                    <li>{{ __('Geef aan wanneer het defect begon.') }}</li>
                    <li>{{ __('Een nieuwe storing krijgt de status Open.') }}</li>
                    <li>{{ __('Een planner kan de storing daarna inplannen.') }}</li>
                </ul>
            </div>

            <div class="rounded-xl border-l-4 border-brand-yellow bg-brand-yellow-light p-4 text-sm">
                <p class="font-semibold text-brand-black">{{ __('Let op') }}</p>
                <p class="mt-1 text-slate-700">{{ __('Een urgente storing verdient duidelijke prioritering.') }}</p>
            </div>
        </aside>
    </div>
</section>
