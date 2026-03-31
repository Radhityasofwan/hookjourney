<x-filament-panels::page>
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold">Analytics Dashboard</h2>
            <p class="text-gray-500">
                Ringkasan KPI, kesehatan konten, engagement, dan tren pertumbuhan untuk merchant.
            </p>
        </div>

        <x-filament-widgets::widgets :widgets="$this->getHeaderWidgets()" />

        <x-filament-widgets::widgets :widgets="$this->getFooterWidgets()" />
    </div>
</x-filament-panels::page>
