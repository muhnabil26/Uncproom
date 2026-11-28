<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum rows to export
    |--------------------------------------------------------------------------
    */
    'excel_max_rows' => (int) env('REPORTS_EXCEL_MAX_ROWS', 5000),
    'pdf_max_rows' => (int) env('REPORTS_PDF_MAX_ROWS', 1000),

];
