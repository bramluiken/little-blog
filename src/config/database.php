<?php
/**
 * Database Configuration
 *
 * PostgreSQL connection settings
 */

return [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => getenv('DB_PORT') ?: '5432',
    'database' => getenv('DB_NAME') ?: 'littleblog',
    'username' => getenv('DB_USER') ?: 'littleblog_user',
    'password' => getenv('DB_PASS') ?: 'your_secure_password_here',
];
