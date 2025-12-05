<?php

return [
	'mode'                  => 'utf-8',
	'format'                => 'A4',
	'author'                => '',
	'subject'               => '',
	'keywords'              => '',
	'creator'               => 'Laravel Pdf',
	'display_mode'          => 'fullpage',
	'tempDir'               => base_path('../temp/'),
	'pdf_a'                 => false,
	'pdf_a_auto'            => false,
	'icc_profile_path'      => '',
    'defaultCssFile'        => false,
    'pdfWrapper'            => 'misterspelik\LaravelPdf\Wrapper\PdfWrapper',
    
    // Font configuration for Arabic support
    'font_path'             => storage_path('fonts/'),
    'font_data'             => [
        'cairo' => [
            'R'  => 'Cairo-Regular.ttf',
            'B'  => 'Cairo-Bold.ttf',
            'I'  => 'Cairo-Regular.ttf',
            'BI' => 'Cairo-Bold.ttf',
            'useOTL' => 0xFF,   // Enable OpenType layout (Arabic shaping)
            'useKashida' => 75, // Optional: smoother Arabic justification
        ],
        'dejavusans' => [
            'R'  => 'DejaVuSans.ttf',
            'B'  => 'DejaVuSans.ttf',
            'I'  => 'DejaVuSans.ttf',
            'BI' => 'DejaVuSans.ttf',
        ],
    ],
];
