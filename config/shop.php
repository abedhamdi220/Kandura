<?php
return [
    'currency' => 'aed',
    // VAT is applied to the discounted products amount only; shipping is excluded.
    'tax_rate' => 0.15,
    'shipping_cost' => 20.00,
    // Customer-created designs use a server-controlled base price.
    'design_base_price' => (float) env('SHOP_DESIGN_BASE_PRICE', 150.00),
];
