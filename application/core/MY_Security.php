<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Security extends CI_Security
{
    public function csrf_verify()
    {
        // Termasuk AJAX yang mengirim JSON tanpa mengubah isi permintaan.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cookie = $_COOKIE[$this->_csrf_cookie_name] ?? null;
            if (!is_string($cookie) || !preg_match('/\A[0-9a-f]{32}\z/i', $cookie)
                || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
                $this->csrf_show_error();
            }
            if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $_POST[$this->_csrf_token_name] = $_SERVER['HTTP_X_CSRF_TOKEN'];
            }
        }
        return parent::csrf_verify();
    }

    // Hanya cookie pembanding CSRF yang boleh dibaca JS. Sesi dan remember tetap HttpOnly.
    public function csrf_set_cookie()
    {
        setcookie($this->_csrf_cookie_name, $this->_csrf_hash, [
            'expires' => time() + $this->_csrf_expire,
            'path' => config_item('cookie_path'),
            'domain' => config_item('cookie_domain'),
            'secure' => (bool)config_item('cookie_secure'),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        return $this;
    }

    public function csrf_show_error()
    {
        log_message('error', 'CSRF');
        show_error('Sesi formulir kedaluwarsa atau tidak valid. Muat ulang halaman dan coba lagi.', 403);
    }
}
