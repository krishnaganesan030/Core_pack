@php
    $bannerPath = public_path('images/invoices/header-banner.png');
    $bannerBase64 = file_exists($bannerPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($bannerPath)) : '';

    $invoiceNumber = $order->invoice_number;
    $invoiceDate = ($order->placed_at ?? $order->created_at)->format('d F Y');
    $estimatedDelivery = $estimatedDeliveryDate ?? ($order->placed_at ?? $order->created_at)->copy()->addDays(7)->format('d F Y');

    $shipping = $order->shipping_address_snapshot ?? [];
    $billing = $order->billing_address_snapshot ?? [];

    $shippingState = $shipping['state'] ?? ($shipping['city'] ?? 'Uttar Pradesh');
    $deliveryState = $shipping['city'] ?? ($shipping['state'] ?? 'Delhi');

    $firstPayment = $order->payments->first();
    $paymentMethod = $firstPayment?->method ? ucfirst(str_replace('_', ' ', $firstPayment->method)) : 'Online Transfer';
    $paymentStatus = ucfirst($order->payment_status ?? 'Paid');

    $transactionId = $firstPayment?->provider_reference;
    if (empty($transactionId) || $transactionId === $order->number || str_starts_with((string) $transactionId, 'MOCK-') || str_starts_with((string) $transactionId, 'mock_')) {
        $year = $order->placed_at?->format('Y') ?? date('Y');
        $transactionId = 'TXN-'.$year.'-'.strtoupper(substr(hash('sha256', (string) $order->id.$order->number), 0, 12));
    }

    $customerName = $billing['recipient_name']
        ?? ($shipping['recipient_name']
        ?? ($order->user?->name ?? 'Emily Carter'));

    $customerAddressParts = array_filter([
        $shipping['line_1'] ?? $billing['line_1'] ?? null,
        $shipping['line_2'] ?? $billing['line_2'] ?? null,
        $shipping['city'] ?? $billing['city'] ?? null,
        $shipping['state'] ?? $billing['state'] ?? null,
        $shipping['postal_code'] ?? $billing['postal_code'] ?? null,
        $shipping['country_code'] ?? $billing['country_code'] ?? null,
    ]);
    $customerAddress = !empty($customerAddressParts)
        ? implode(', ', $customerAddressParts)
        : '789 Oak Lane, Apartment 12, Chicago, IL 60614, USA';

    $customerPhone = $shipping['phone'] ?? ($billing['phone'] ?? ($order->user?->phone ?? '+91 912345678'));
    $customerEmail = $order->email ?? ($order->user?->email ?? 'emily.carter@email.com');

    $merchant = $merchant ?? [];
    $supplierName = ($merchant['name'] ?? null) ?: 'Creative Company';
    $supplierAddress = ($merchant['address'] ?? null) ?: '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India';
    $supplierPhone = ($merchant['phone'] ?? null) ?: '+91 80 4567 8900';
    $supplierEmail = ($merchant['email'] ?? null) ?: 'career@accessories.com';
    $gstin = ($merchant['gstin'] ?? null) ?: '27AATCM9687K1Z7';

    $subtotalVal = ($order->subtotal_minor ?? 0) / 100;
    $taxVal = ($order->tax_minor ?? 0) / 100;
    $shippingVal = ($order->shipping_minor ?? 0) / 100;
    $discountVal = ($order->discount_minor ?? 0) / 100;
    $totalVal = ($order->total_minor ?? 0) / 100;

    $taxPercent = ($order->subtotal_minor > 0 && $order->tax_minor > 0)
        ? round(($order->tax_minor / $order->subtotal_minor) * 100)
        : 18;

    $isPaid = in_array(strtolower($order->payment_status ?? ''), ['paid', 'completed']);
    $amountPaidVal = $isPaid ? $totalVal : 0;
    $amountDueVal = $isPaid ? 0 : $totalVal;

    $formatMoney = static function (float $amount): string {
        return fmod($amount, 1.0) == 0.0
            ? '₹ ' . number_format($amount, 0)
            : '₹ ' . number_format($amount, 2);
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tax Invoice - {{ $order->number }}</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            color-scheme: light;
            --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            --color-ink: #111827;
            --color-muted: #4b5563;
            --color-light-gray: #6b7280;
            --color-border: #e5e7eb;
            --color-card-bg: #ffffff;
        }

        body {
            background-color: #f3f4f6;
            color: var(--color-ink);
            font-family: var(--font-sans);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            padding: 24px 16px 40px 16px;
        }

        /* Screen Action Toolbar */
        .screen-toolbar {
            max-width: 780px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            background: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .screen-toolbar .badge {
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
        }

        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #000000;
            color: #ffffff;
            border: none;
            padding: 7px 16px;
            font-family: var(--font-sans);
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .btn-print:hover {
            background: #27272a;
        }

        /* Invoice Sheet Canvas */
        .invoice-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 4px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
            overflow: hidden;
        }

        /* Top Header Image Banner (Edge-to-Edge) */
        .invoice-header-banner {
            position: relative;
            width: 100%;
            line-height: 0;
            background: #ffffff;
        }

        .invoice-header-banner img.banner-image {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Optional merchant logo override */
        .merchant-logo-overlay {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .merchant-logo-overlay img {
            max-height: 38px;
            max-width: 160px;
            object-fit: contain;
        }

        /* 4-Column Quick Metadata Strip */
        .meta-strip {
            display: grid;
            grid-template-columns: 1.25fr 1fr 1fr 1fr;
            gap: 16px;
            padding: 16px 36px 14px 36px;
            background: #ffffff;
        }

        .meta-col {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 500;
            color: #4b5563;
            margin-bottom: 4px;
        }

        .meta-value {
            font-family: var(--font-mono);
            font-size: 13.5px;
            font-weight: 700;
            color: #000000;
            letter-spacing: 0.2px;
        }

        /* Full Width Edge-to-Edge Divider Line */
        .edge-divider {
            width: 100%;
            height: 1px;
            background-color: var(--color-border);
            border: none;
            margin: 0;
        }

        /* Main Container for Cards */
        .cards-container {
            padding: 24px 36px 8px 36px;
        }

        /* Rounded Cards */
        .info-card {
            background: var(--color-card-bg);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            padding: 22px 28px;
            margin-bottom: 22px;
        }

        /* Card 1: 3-Column Rows */
        .card-row-three {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 18px;
        }

        .col-item {
            display: flex;
            flex-direction: column;
        }

        .col-label {
            font-family: var(--font-mono);
            font-size: 10.5px;
            font-weight: 600;
            color: var(--color-light-gray);
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 4px;
        }

        .col-value {
            font-family: var(--font-mono);
            font-size: 13.5px;
            font-weight: 600;
            color: #111827;
        }

        /* Customer & Supplier Grid */
        .card-row-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 22px;
        }

        .details-heading {
            font-family: var(--font-mono);
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }

        .details-name {
            font-family: var(--font-mono);
            font-size: 12.5px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 3px;
        }

        .details-line {
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #4b5563;
            line-height: 1.5;
            margin-bottom: 2px;
        }

        /* Card 2: Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 700;
            color: #111827;
            padding-bottom: 14px;
        }

        .items-table th.col-product {
            text-align: left;
            width: 48%;
        }

        .items-table th.col-qty {
            text-align: center;
            width: 14%;
        }

        .items-table th.col-price {
            text-align: right;
            width: 19%;
        }

        .items-table th.col-total {
            text-align: right;
            width: 19%;
        }

        .items-table td {
            font-family: var(--font-mono);
            font-size: 13px;
            color: #1f2937;
            padding: 9px 0;
            vertical-align: top;
        }

        .items-table td.col-product {
            text-align: left;
            font-weight: 500;
            color: #111827;
        }

        .items-table td.col-qty {
            text-align: center;
            color: #111827;
        }

        .items-table td.col-price {
            text-align: right;
            color: #111827;
            white-space: nowrap;
        }

        .items-table td.col-total {
            text-align: right;
            color: #111827;
            white-space: nowrap;
        }

        /* Totals Block */
        .totals-container {
            width: 310px;
            margin-left: auto;
            margin-top: 24px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            font-family: var(--font-mono);
            font-size: 13px;
            color: #111827;
        }

        .totals-row .t-label {
            color: #374151;
        }

        .totals-row .t-value {
            font-weight: 600;
            white-space: nowrap;
        }

        .totals-row.final-total {
            font-weight: 800;
        }

        .totals-row.final-total .t-label,
        .totals-row.final-total .t-value {
            font-weight: 800;
            color: #000000;
        }

        /* Declaration & Footer Section */
        .bottom-section {
            padding: 4px 36px 24px 36px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 28px;
        }

        .declaration-col {
            flex: 1.4;
        }

        .declaration-heading {
            font-family: var(--font-mono);
            font-size: 13.5px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 7px;
        }

        .declaration-body {
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #374151;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .contact-intro {
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #374151;
            line-height: 1.45;
            margin-bottom: 4px;
        }

        .contact-entry {
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #374151;
            line-height: 1.45;
        }

        .signoff-col {
            flex: 1;
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .purchase-label {
            font-family: var(--font-mono);
            font-size: 11px;
            color: #4b5563;
            margin-bottom: 4px;
        }

        .footer-logo-text {
            font-family: var(--font-mono);
            font-size: 22px;
            font-weight: 800;
            color: #000000;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            line-height: 1.1;
        }

        .signoff-col img {
            max-height: 38px;
            max-width: 160px;
            object-fit: contain;
            margin-bottom: 8px;
        }

        .thank-you-msg {
            font-family: var(--font-mono);
            font-size: 11px;
            color: #374151;
            line-height: 1.45;
            max-width: 250px;
            text-align: right;
        }

        /* Full-Width System Footer Black Bar */
        .system-footer-strip {
            width: 100%;
            background-color: #000000;
            color: #ffffff;
            text-align: center;
            padding: 12px 16px;
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.3px;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        /* Print Media Styles */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .screen-toolbar {
                display: none !important;
            }

            .invoice-sheet {
                max-width: 100%;
                margin: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }

            .info-card,
            .items-table tr,
            .bottom-section,
            .totals-container {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .cards-container,
            .meta-strip,
            .bottom-section {
                padding-left: 24px;
                padding-right: 24px;
            }

            .invoice-header-banner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .system-footer-strip {
                background-color: #000000 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .info-card {
                border: 1px solid #d1d5db !important;
            }
        }

        @media (max-width: 640px) {
            body {
                padding: 12px 8px;
            }

            .meta-strip,
            .cards-container,
            .bottom-section {
                padding-left: 14px;
                padding-right: 14px;
            }

            .meta-strip {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .card-row-three {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .card-row-details {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .bottom-section {
                flex-direction: column;
                gap: 20px;
            }

            .signoff-col {
                align-items: flex-start;
                text-align: left;
            }

            .thank-you-msg {
                text-align: left;
            }

            .totals-container {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <!-- On-Screen Navigation & Print Toolbar -->
    <div class="screen-toolbar">
        <span class="badge">Order #{{ $order->number }} &bull; Tax Invoice</span>
        <button type="button" class="btn-print" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Print / Save PDF
        </button>
    </div>

    <!-- Official Invoice Document Canvas -->
    <main class="invoice-sheet">
        <!-- Header Banner: Logo on Left and Tax invoice on Right -->
        <header class="invoice-header-banner" style="display: flex; align-items: center; justify-content: space-between; padding: 28px 36px 18px; min-height: 90px; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-bottom: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center;">
                @if (!empty($merchant['logo']))
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($merchant['logo']) }}" alt="{{ $merchant['name'] }}" style="max-height: 52px; max-width: 220px; object-fit: contain;">
                @else
                    <span style="font-size: 26px; font-weight: 800; letter-spacing: 0.04em; color: #111827;">{{ $supplierName }}</span>
                @endif
            </div>
            <div style="font-size: 32px; font-weight: 700; color: #111827; letter-spacing: -0.02em;">
                Tax invoice
            </div>
        </header>

        <!-- 4-Column Quick Metadata Strip -->
        <section class="meta-strip">
            <div class="meta-col">
                <div class="meta-label">GSTIN Number</div>
                <div class="meta-value">{{ $gstin }}</div>
            </div>
            <div class="meta-col">
                <div class="meta-label">Order ID</div>
                <div class="meta-value">{{ $order->number }}</div>
            </div>
            <div class="meta-col">
                <div class="meta-label">Order Status</div>
                <div class="meta-value">{{ ucfirst($order->status ?? 'Delivered') }}</div>
            </div>
            <div class="meta-col">
                <div class="meta-label">Transaction ID</div>
                <div class="meta-value">{{ $transactionId }}</div>
            </div>
        </section>

        <!-- Full-Width Divider Line -->
        <hr class="edge-divider">

        <div class="cards-container">
            <!-- Card 1: Dates, Delivery, Customer & Supplier Details -->
            <section class="info-card">
                <!-- Row 1: Dates & Numbers -->
                <div class="card-row-three">
                    <div class="col-item">
                        <div class="col-label">INVOICE DATE</div>
                        <div class="col-value">{{ $invoiceDate }}</div>
                    </div>
                    <div class="col-item">
                        <div class="col-label">INVOICE NUMBER</div>
                        <div class="col-value">{{ $invoiceNumber }}</div>
                    </div>
                    <div class="col-item">
                        <div class="col-label">ESTIMATED DELIVERY DATE</div>
                        <div class="col-value">{{ $estimatedDelivery }}</div>
                    </div>
                </div>

                <!-- Row 2: Addresses & Payment -->
                <div class="card-row-three">
                    <div class="col-item">
                        <div class="col-label">SHIPPING ADDRESS</div>
                        <div class="col-value">{{ $shippingState }}</div>
                    </div>
                    <div class="col-item">
                        <div class="col-label">PAYMENT METHOD / STATUS</div>
                        <div class="col-value">{{ $paymentMethod }} / {{ $paymentStatus }}</div>
                    </div>
                    <div class="col-item">
                        <div class="col-label">DELIVERY ADDRESS</div>
                        <div class="col-value">{{ $deliveryState }}</div>
                    </div>
                </div>

                <!-- Row 3: Customer & Supplier's Details -->
                <div class="card-row-details">
                    <div class="details-col">
                        <div class="details-heading">Customer Details</div>
                        <div class="details-name">{{ $customerName }}</div>
                        <div class="details-line">{{ $customerAddress }}</div>
                        <div class="details-line">{{ $customerPhone }}</div>
                        <div class="details-line">{{ $customerEmail }}</div>
                    </div>
                    <div class="details-col">
                        <div class="details-heading">Supplier's Details</div>
                        <div class="details-name">{{ $supplierName }}</div>
                        <div class="details-line">{{ $supplierAddress }}</div>
                        <div class="details-line">{{ $supplierPhone }}</div>
                        <div class="details-line">{{ $supplierEmail }}</div>
                    </div>
                </div>
            </section>

            <!-- Card 2: Line Items & Totals Breakdown -->
            <section class="info-card">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th class="col-product">Product</th>
                            <th class="col-qty">Quantity</th>
                            <th class="col-price">Price</th>
                            <th class="col-total">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            @php
                                $unitPrice = ($item->unit_price_minor ?? 0) / 100;
                                $lineTotal = ($item->line_total_minor ?? 0) / 100;
                            @endphp
                            <tr>
                                <td class="col-product">{{ $item->product_name }}</td>
                                <td class="col-qty">{{ $item->quantity }}</td>
                                <td class="col-price">{{ $formatMoney($unitPrice) }}</td>
                                <td class="col-total">{{ $formatMoney($lineTotal) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="col-product">No items recorded</td>
                                <td class="col-qty">0</td>
                                <td class="col-price">₹ 0</td>
                                <td class="col-total">₹ 0</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Right-Aligned Financial Totals Summary -->
                <div class="totals-container">
                    <div class="totals-row">
                        <span class="t-label">Subtotal</span>
                        <span class="t-value">{{ $formatMoney($subtotalVal) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="t-label">Total excluding tax ({{ $taxPercent }}%)</span>
                        <span class="t-value">{{ $formatMoney($subtotalVal) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="t-label">GST/Tax</span>
                        <span class="t-value">{{ $formatMoney($taxVal) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="t-label">Shipping Fee</span>
                        <span class="t-value">{{ $formatMoney($shippingVal) }}</span>
                    </div>
                    @if ($discountVal > 0)
                        <div class="totals-row">
                            <span class="t-label">Discount</span>
                            <span class="t-value">- {{ $formatMoney($discountVal) }}</span>
                        </div>
                    @endif
                    <div class="totals-row final-total">
                        <span class="t-label">Final Total</span>
                        <span class="t-value">{{ $formatMoney($totalVal) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="t-label">Amount Paid</span>
                        <span class="t-value">{{ $formatMoney($amountPaidVal) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="t-label">Amount Due</span>
                        <span class="t-value">{{ $formatMoney($amountDueVal) }}</span>
                    </div>
                </div>
            </section>
        </div>

        <!-- Declaration & Sign-Off Section -->
        <section class="bottom-section">
            <div class="declaration-col">
                <div class="declaration-heading">Declaration</div>
                <p class="declaration-body">
                    This Invoice Certifies The Accuracy Of The Provided Information And Acknowledges Receipt Of Goods/Services, Inviting Prompt Notification Of Any Discrepancies.
                </p>
                <p class="contact-intro">For Any Questions Or Issues Related To This Invoice, Feel Free To Contact Us:</p>
                <p class="contact-entry">Ph Number : {{ $supplierPhone }}</p>
                <p class="contact-entry">E-Mail : {{ $supplierEmail }}</p>
            </div>
            <div class="signoff-col">
                <div class="purchase-label">Purchase Made On</div>
                @if (!empty($merchant['logo']))
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($merchant['logo']) }}" alt="{{ $merchant['name'] }}">
                @else
                    <div class="footer-logo-text">LOGO HERE</div>
                @endif
                <p class="thank-you-msg">Thank You For Your Purchase! We Appreciate Your Business.</p>
            </div>
        </section>

        <!-- Full-Width Black System Footer Bar -->
        <footer class="system-footer-strip">
            This Is A System-Generated Invoice. No Physical Signature Or Stamp Is Required.
        </footer>
    </main>

    @if (!empty($autoPrint))
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
    @endif
</body>
</html>
