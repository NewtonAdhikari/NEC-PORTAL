<?php
declare(strict_types=1);

/**
 * Application configuration.
 * Values can be overridden through the .env file (parsed in database.php
 * and here through getenv-style loading).
 */
return [
    'app_name'      => 'NEC PREP',
    'app_fullname'  => 'Nepal Engineering Council Licence Examination Preparation Portal',
    'app_tagline'   => 'Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.',
    'base_url'      => null, // null = auto-detect; set explicitly if deployed in a subfolder with rewrites
    'timezone'      => 'Asia/Kathmandu',
    'session_name'  => 'necprep_session',
    'session_timeout_minutes' => 120,
    'upload_max_mb' => 10,
    'upload_dir'    => BASE_PATH . '/storage/uploads',
    'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
    'allowed_mimes' => [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'doc'  => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ],
];
