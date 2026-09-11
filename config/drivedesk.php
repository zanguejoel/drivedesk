<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dealership defaults
    |--------------------------------------------------------------------------
    |
    | Alberta only charges the 5% federal GST on vehicle sales, applied to the
    | purchase price net of any trade-in. The shop labour rate is the default
    | for new service appointments and can be overridden per appointment.
    |
    */

    'dealership_name' => env('DEALERSHIP_NAME', 'DriveDesk Motors Edmonton'),

    'sales_tax_rate' => (float) env('SALES_TAX_RATE', 0.05),

    'labor_rate' => (float) env('SERVICE_LABOR_RATE', 165.00),

];
