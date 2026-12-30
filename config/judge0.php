<?php

return [
    'url' => env('JUDGE0_URL', 'https://ce.judge0.com'),
    'token' => env('JUDGE0_TOKEN'),
    'languages' => [
        'php' => 98,
        'javascript' => 102,
        'go' => 107,
        'cpp' => 105,
    ],
    // [FITUR: JUDGE0] Kode mata kuliah menentukan bahasa. Daftar languages di atas memetakan bahasa ke ID Judge0.
    'course_languages' => [
        'AP-203' => 'go',
        'SD-204' => 'cpp',
    ],
    'language_labels' => [
        'go' => 'Go 1.23.5',
        'cpp' => 'C++ (GCC 14.1)',
    ],
];
