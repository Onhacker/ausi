<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Dimuat setelah config.php agar nilai khusus hosting dan penyimpanan sesi tetap utuh.
$config['log_threshold'] = [1, 3];
$config['log_path'] = APPPATH.'logs/operasional/';
$config['log_file_permissions'] = 0600;
$config['sess_samesite'] = 'Lax';
$config['cookie_secure'] = !empty($config['cookie_secure']) || is_https();
$config['cookie_httponly'] = TRUE;
$config['csrf_protection'] = TRUE;
$config['csrf_token_name'] = 'ausi_csrf';
$config['csrf_cookie_name'] = 'ausi_csrf_cookie';
$config['csrf_expire'] = 7200;
$config['csrf_regenerate'] = FALSE; // Beberapa tab POS dapat mengirim permintaan paralel.
