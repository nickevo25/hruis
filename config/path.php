<?php
// Detect protocol (HTTP or HTTPS)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
    ? "https://" 
    : "http://";

// Detect host (localhost, domain, etc.)
$host = $_SERVER['HTTP_HOST'];

// Automatically detect project folder name
$projectFolder = '/' . basename(dirname(__DIR__)); 
// This will get "/hruis" automatically from the folder name

// Base URLs
define('BASE_URL', $protocol . $host . $projectFolder);
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname(__DIR__)), '/'));

// Paths (server-side)
define('VIEW_PATH', BASE_PATH . '/app/views');
define('CONTROLLER_PATH', BASE_PATH . '/app/controllers');
define('MODEL_PATH', BASE_PATH . '/app/models');
define('HELPER_PATH', BASE_PATH . '/app/helpers');
define('UPLOAD_PATH', BASE_PATH . '/public/uploads');
define('ASSET_PATH', BASE_PATH . '/public/assets');
define('TCPDF_PATH', BASE_PATH . '/tcpdf');

// Paths (server-side)
define('GENERATED_PATH', BASE_PATH . '/generated');
define('APPROVED_LEAVE_PATH', GENERATED_PATH . '/approved_leave');
define('APPROVED_NOA_PATH', GENERATED_PATH . '/approved_noa');

// URLs (web) - if you need browser access
define('GENERATED_URL', BASE_URL . '/generated');
define('APPROVED_LEAVE_URL', GENERATED_URL . '/approved_leave');
define('APPROVED_NOA_URL', GENERATED_URL . '/approved_noa');

// URLs (web)
define('VIEW_URL', BASE_URL . '/app/views');
define('ASSET_URL', BASE_URL . '/public/assets');
define('UPLOAD_URL', BASE_URL . '/public/uploads');
define('FORM_URL', BASE_URL . '/forms');
define('CONTROLLER_URL', BASE_URL . '/app/controllers');
define('PDF_URL', BASE_URL . '/pdf');
define('EXPORT_URL', BASE_URL . '/export');
define('CSV_URL', BASE_URL . '/public/upload');
define('API_URL', BASE_URL . '/api');

// Common pages
define('HRIS_PAGE', VIEW_URL . '/hris.php');
define('LOGIN_PAGE', VIEW_URL . '/login.php');
define('DASHBOARD_PAGE', VIEW_URL . '/dashboard.php');
define('ERROR_PAGE', VIEW_URL . '/error.php');

// Database connection path
define('DB_CONN', MODEL_PATH . '/db_connection.php');
define('TCPDF', TCPDF_PATH . '/tcpdf.php');

// Default page
define('DEFAULT_PAGE', HRIS_PAGE);

// Load helper
require_once HELPER_PATH . '/url_helper.php';
