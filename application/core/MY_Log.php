<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Log extends CI_Log
{
    public function __construct()
    {
        $path = config_item('log_path');
        if (is_link(rtrim($path, '/')) || (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path))) {
            $this->_enabled = false;
            return;
        }
        parent::__construct();
        // Bersihkan hanya berkas log aplikasi di direktori khusus, sekali per hari.
        if ($this->_enabled && !file_exists($path.'log-'.date('Y-m-d').'.php')) {
            $cutoff = date('Y-m-d', strtotime('-30 days'));
            foreach (glob($path.'log-????-??-??.php') ?: [] as $file) {
                if (preg_match('/^log-(\d{4}-\d{2}-\d{2})\.php$/', basename($file), $m)
                    && $m[1] < $cutoff && !is_link($file)) {
                    @unlink($file);
                }
            }
        }
    }

    // Jangan meneruskan SQL, nama pelanggan, URL, token atau isi permintaan.
    public function write_log($level, $msg)
    {
        if (strtolower($level) !== 'error') return false;
        $text = (string)$msg;
        $kind = match (true) {
            $text === 'CSRF' => 'CSRF',
            str_starts_with($text, '404 Page') => 'HTTP_404',
            str_starts_with($text, 'Query error') => 'DATABASE',
            str_starts_with($text, 'Refund POS') => 'REFUND',
            str_starts_with($text, 'Severity:') => 'PHP',
            default => 'APP',
        };
        $site = '';
        if ($kind === 'PHP' && preg_match('~/([a-zA-Z0-9_.-]+\.php) (\d+)$~D', $text, $match)) {
            $site = $match[1].':'.$match[2];
        } else {
            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12) as $frame) {
                if (isset($frame['file']) && str_starts_with($frame['file'], APPPATH)) {
                    $site = basename($frame['file']).':'.$frame['line'];
                    break;
                }
            }
        }
        return parent::write_log('error', trim($kind.' '.$site));
    }

    public function activity($session, string $action, ?int $reference = null): void
    {
        if (!$session->userdata('admin_login')) return;
        $event = [
            'account' => substr(hash('sha256', (string)$session->userdata('admin_username')), 0, 16),
            'role' => $session->userdata('admin_level') === 'admin' ? 'admin' : 'kasir',
            'action' => $action,
        ];
        if ($reference !== null) $event['id'] = $reference;
        parent::write_log('info', 'ACTIVITY '.json_encode($event));
    }
}
