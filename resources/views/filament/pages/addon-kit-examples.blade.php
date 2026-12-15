<x-filament-panels::page>
    <x-filament::section
        heading="Reference records"
        description="Create records from the add-on's authenticated web route, then inspect the result here."
        icon="phosphor-flask-light"
        collapsible
        persist-collapsed
    >
        <p>You own {{ $this->recordCount() }} example record(s).</p>
    </x-filament::section>
</x-filament-panels::page>
