<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Shipping Labels – Amsukham</title>
<style>
    @page {
        size: A4 portrait;
        margin: 10mm 12mm;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 11pt;
        color: #000;
        background: #fff;
        width: 100%;
    }

    /* ── Each label takes up full width, stacked vertically ── */
    .label {
        width: 100%;
        border: 1pt solid #aaa;
        padding: 8mm 10mm 6mm 10mm;
        margin-bottom: 0;
        page-break-inside: avoid;
    }

    /* Separator line between labels on same page */
    .label + .label {
        border-top: none;
    }

    /* Force a page break after every 3rd label */
    .page-break {
        page-break-after: always;
    }

    /* ── Header ── */
    .label-header {
        width: 100%;
        margin-bottom: 4mm;
    }
    .brand-name {
        font-size: 16pt;
        font-weight: bold;
        letter-spacing: 1pt;
        text-transform: uppercase;
        display: block;
    }
    .order-number {
        font-size: 9pt;
        color: #444;
        font-weight: bold;
        display: block;
        margin-top: 1mm;
    }

    /* ── Address section ── */
    .to-label {
        font-size: 9pt;
        text-transform: uppercase;
        letter-spacing: 1pt;
        color: #666;
        margin-bottom: 1.5mm;
    }
    .customer-name {
        font-size: 13pt;
        font-weight: bold;
        margin-bottom: 1.5mm;
    }
    .address-block {
        font-size: 10pt;
        line-height: 1.55;
        margin-bottom: 2.5mm;
    }
    .phone {
        font-size: 11pt;
        font-weight: bold;
        margin-bottom: 3mm;
    }

    /* ── Dashed divider ── */
    .divider {
        border: none;
        border-top: 1pt dashed #888;
        margin: 3mm 0;
    }

    /* ── Products ── */
    .product-title {
        font-size: 8pt;
        text-transform: uppercase;
        letter-spacing: 1pt;
        color: #555;
        margin-bottom: 1.5mm;
    }
    .product-line {
        font-size: 10pt;
        line-height: 1.5;
    }

    /* ── Thank you ── */
    .thank-you {
        font-size: 8pt;
        font-style: italic;
        color: #555;
        text-align: right;
        margin-top: 3mm;
    }
</style>
</head>
<body>

@foreach($orders as $index => $order)

<div class="label {{ ($index + 1) % 3 === 0 ? 'page-break' : '' }}">

    {{-- Header --}}
    <div class="label-header">
        <span class="brand-name">Amsukham</span>
        <span class="order-number">ORDER: {{ $order->order_number }}</span>
    </div>

    {{-- To --}}
    <div class="to-label">To:</div>
    <div class="customer-name">{{ $order->billing_name }}</div>

    {{-- Address --}}
    <div class="address-block">
        {{ $order->billing_address }},
        {{ $order->billing_city }}, {{ $order->billing_state }} – {{ $order->billing_pincode }}@if($order->billing_country && strtolower(trim($order->billing_country)) !== 'india'), {{ $order->billing_country }}@endif
    </div>

    {{-- Phone --}}
    <div class="phone">Mobile: {{ $order->billing_phone }}</div>

    {{-- Divider --}}
    <hr class="divider">

    {{-- Products --}}
    <div class="product-title">Product Details</div>
    @foreach($order->items as $item)
        <div class="product-line">
            {{ $item->product_name }}@if($item->productColor && $item->productColor->color) ({{ $item->productColor->color->name }})@endif &times; {{ $item->quantity }}
        </div>
    @endforeach

    {{-- Thank you --}}
    <div class="thank-you">Thank you for shopping from Amsukham by Ram</div>

</div>

@endforeach

</body>
</html>
