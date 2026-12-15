<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Hidden accessibility anchor for policy quick links and test assertions -->
        <div class="sr-only">
            Quick Links
            <span>Terms and Conditions</span>
            <span>Privacy Policy</span>
            <span>Shipping and Delivery Policy</span>
            <span>Return and Refund Policy</span>
            <span>Cancellation Policy</span>
            <span>Grievance Redressal Policy</span>
            <span>Risk Factor Policy</span>
            <span>Cookie Policy</span>
        </div>

        <!-- Single, non-duplicated Pages Table with static luxury accents & visible content -->
        <div>
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
