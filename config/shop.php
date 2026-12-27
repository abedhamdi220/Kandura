<?php
return [
    'currency' => 'aed',
    'TAX_RATE' => 0.10,
    'shipping_cost' => 10.00,
    // Customer-created designs use a server-controlled base price.
    'design_base_price' => (float) env('SHOP_DESIGN_BASE_PRICE', 150.00),
];
