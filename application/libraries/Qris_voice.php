<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sinyal untuk kasir, bukan bukti pelunasan. Tidak menulis ke tabel apa pun.
 * Tanggal Gmail di Gmail_sync_service disimpan dalam zona Asia/Makassar.
 */
final class Qris_voice
{
    private const MAX_AGE = 600;
    private const LIMIT = 50;
    // Sidik Kode PAN merchant wondr yang cocok dengan QRIS kafe dan biliar AUSI.
    // Perbarui bersamaan jika rekening penerima QRIS diganti.
    private const MERCHANT_HASH = '18db63bf2313d093d0df896fd6fa977afe84fda2767220701b711ffc8589a2e0';
    private const REJECT = '/\b(?:gagal|belum|pending|ditolak|batal|dibatalkan|pembatalan|refund(?:ed)?|pengembalian|reversal|reversed|failed|unsuccessful|settlement|kedaluwarsa|expired|simulasi|debit|debet|keluar|melakukan pembayaran|dalam proses|tertunda)\b/i';

    public static function recent(string $received): bool
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar'));
        return $received >= $now->modify('-'.self::MAX_AGE.' seconds')->format('Y-m-d H:i:s')
            && $received <= $now->format('Y-m-d H:i:s');
    }

    /** Gunakan hasil autentikasi Gmail, bukan nama tampilan atau isi surat. */
    public static function trusted(array $headers, string $subject = ''): bool
    {
        $from = $auth = [];
        foreach ($headers as $h) {
            $name = strtolower($h['name'] ?? '');
            $value = trim($h['value'] ?? '');
            if ($name === 'from') $from[] = $value;
            if ($name === 'authentication-results') $auth[] = $value;
        }
        if (count($from) !== 1 || count($auth) !== 1) return false;
        $address = strtolower($from[0]);
        if (preg_match('/^[^<>]*<([^<>]+)>$/D', $address, $m)) $address = trim($m[1]);
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) return false;
        if (self::wondrSubject($subject) && $address !== 'noreply@bni.co.id') return false;
        $domain = substr(strrchr($address, '@'), 1);
        if ($domain !== 'bni.co.id' && !str_ends_with($domain, '.bni.co.id')) return false;
        if (!preg_match('/^mx\.google\.com\s*;/i', $auth[0])) return false;
        return (bool)preg_match('/;\s*dmarc=pass\b[^;]*\bheader\.from='
            .preg_quote($domain, '/').'(?:\s|;|$)/i', $auth[0]);
    }

    private static function wondrSubject(string $subject): bool
    {
        return strcasecmp(trim($subject), 'Transaksi diterima!') === 0;
    }

    public static function candidate(string $subject, string $snippet): bool
    {
        // Cuplikan wondr berakhir sebelum rincian pembayaran, tanpa kata QRIS.
        return self::wondrSubject($subject)
            || preg_match('/\bQRIS\b/i', $subject.' '.$snippet)
            || preg_match('/^Notifikasi (?:Transaksi|Pembayaran)(?: Merchant)?$/iD', trim($subject));
    }

    public static function parse(string $subject, string $body): ?array
    {
        $text = preg_replace('/\s+/u', ' ', html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (!$text || preg_match(self::REJECT, $subject.' '.$text)) return null;
        if (self::wondrSubject($subject)) return self::wondrEvent($text);
        // Pesan wondr yang tak lengkap tidak boleh lolos lewat format QRIS satu nominal.
        if (preg_match('/\b(?:wondr merchant|Kode PAN merchant|Biaya MDR)\b/i', $text)) return null;
        $text = $subject.' '.$text;
        if (!preg_match('/\bQRIS\b/i', $text)) return null;
        // Abaikan hanya imbauan standar di kaki pesan, bukan negasi status transaksi.
        $text = preg_replace('/\b(?:mohon|harap)(?: untuk)? tidak membalas (?:e-?mail|pesan) ini\b/i', '', $text);
        if (preg_match('/^\s*(?:re|fw|fwd)\s*:/i', $subject)
            || preg_match('/\btidak\b/i', $text)
            || !preg_match('/\b(?:berhasil|sukses|success(?:ful)?|diterima|diterimanya|telah menerima pembayaran)\b/i', $text)) {
            return null;
        }
        // Hanya nilai rupiah utuh. Abaikan angka lain seperti tanggal dan nomor rekening.
        preg_match_all('/\b(?:Rp\.?|IDR)\s*([0-9]++(?:[.,][0-9]++)*+)(?![A-Za-z]|[.,]?\s*\d)/i', $text, $amounts);
        if (count($amounts[1]) !== 1) return null;
        $value = $amounts[1][0];
        if (preg_match('/^([1-9]\d{0,2}(?:\.\d{3})+|[1-9]\d*)(?:,00)?$/D', $value, $m)) {
            $amount = (int)str_replace('.', '', $m[1]);
        } elseif (preg_match('/^([1-9]\d{0,2}(?:,\d{3})+|[1-9]\d*)\.00$/D', $value, $m)) {
            $amount = (int)str_replace(',', '', $m[1]);
        } else {
            return null;
        }
        if ($amount < 1 || $amount > 2147483647) return null;
        preg_match_all('/\b(?:(?:no\.?|nomor)\s*(?:referensi|ref\.?|rrn)|rrn|reference (?:number|no\.?))\s*[:#-]?\s*([A-Z0-9-]{6,48})(?![A-Z0-9_\/-])/i', $text, $refs);
        if (count($refs[1]) !== 1 || !preg_match('/\d/', $refs[1][0])) return null;

        return self::event($refs[1][0], $amount);
    }

    private static function event(string $reference, int $amount): array
    {
        return ['key'=>hash('sha256', 'bni-qris:'.strtoupper($reference)), 'amount'=>$amount];
    }

    /** Format wondr menggunakan koma untuk ribuan DAN desimal. Hitung dalam sen. */
    private static function cents(string $value): ?int
    {
        if (!preg_match('/^(0|[1-9]\d{0,9}|[1-9]\d{0,2}(?:,\d{3}){1,3}),(\d{2})$/D', $value, $m)) return null;
        return (int)str_replace(',', '', $m[1]) * 100 + (int)$m[2];
    }

    private static function wondrEvent(string $text): ?array
    {
        if (!preg_match('/\bwondr merchant\b/i', $text)
            || !preg_match('/\bTransaksi diterima!/i', $text)
            || !preg_match('/\bNama merchant AUSI BILLIARD DAN CAFE Lokasi merchant\b/i', $text)
            || preg_match_all('/\bKode PAN merchant\b/i', $text) !== 1
            || !preg_match('/\bKode PAN merchant (\d{19}) ID terminal\b/i', $text, $merchant)
            || hash('sha256', $merchant[1]) !== self::MERCHANT_HASH
            || preg_match_all('/\bRRN\b/i', $text) !== 1
            || !preg_match('/\bRRN ([A-Z0-9]{12}) Kode PAN pelanggan\b/i', $text, $ref)) {
            return null;
        }

        // Penafian setelah rincian transaksi mengandung kata "tidak".
        if (preg_match('/\btidak\b.*\bTotal Rp/i', $text)
            || preg_match('/\btidak (?:berhasil|diterima|sukses|sah|valid)\b/i', $text)
            || preg_match_all('/\b(?:Rp\.?|IDR)\s*[\d]/i', $text) !== 3
            || !preg_match('/\bDetail transaksi Nominal Rp\s*([\d,]+) Biaya MDR Rp\s*([\d,]+) Total Rp\s*([\d,]++)(?= |$)(?! \d)/i', $text, $parts)) {
            return null;
        }
        $nominal = self::cents($parts[1]);
        $fee = self::cents($parts[2]);
        $total = self::cents($parts[3]);
        if ($nominal === null || $fee === null || $total === null || $total <= 0
            || $nominal % 100 !== 0 || $nominal > 214748364700 || $nominal - $fee !== $total) return null;
        // Tagihan pelanggan memakai nominal bruto. MDR tidak mengurangi nilai pesanan.
        return self::event($ref[1], intdiv($nominal, 100));
    }

    /** Bandingkan versi teks dan HTML. Jangan pilih salah satu bila saling bertentangan. */
    public static function parsePayload(string $subject, $payload): ?array
    {
        $event = null;
        foreach (self::bodyTexts($payload) as $text) {
            if ($text === null) return null;
            $parsed = self::parse($subject, $text);
            if (!$parsed) {
                // Beberapa pesan berisi teks pengantar singkat di samping HTML utama.
                if (preg_match(self::REJECT, $text)
                    || preg_match('/\b(?:tidak|rrn|nominal|referensi|kode pan|biaya mdr)\b|\b(?:rp|idr)\.?\s*\d/i', $text)) return null;
                continue;
            }
            if ($event !== null && $event !== $parsed) return null;
            $event = $parsed;
        }
        return $event;
    }

    /** Isi pesan asli tidak disimpan atau diteruskan kepada klien suara. */
    private static function bodyTexts($part): Generator
    {
        if (!$part || $part->getFilename()) return;
        $mime = strtolower((string)$part->getMimeType());
        if (str_starts_with($mime, 'multipart/')) {
            foreach ($part->getParts() ?: [] as $child) {
                yield from self::bodyTexts($child);
            }
            return;
        }
        if (!in_array($mime, ['text/plain','text/html'], true)) return;
        $data = (string)$part->getBody()?->getData();
        $text = strlen($data) <= 524288 ? base64_decode(strtr($data, '-_', '+/'), true) : false;
        if ($text === false) {
            yield null;
            return;
        }
        if ($mime === 'text/html') {
            $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $text);
            $text = strip_tags(str_replace('<', ' <', $text));
        }
        yield trim($text);
    }

    /** Kursor berdasarkan ID sisipan lokal. Gmail mengirim pesan terbaru lebih dahulu. */
    public static function batch($db, int $since, int $latest, bool $canBilliard): array
    {
        $result = ['cursor'=>$latest, 'events'=>[]];
        if ($since >= $latest) return $result;
        $rows = $db->select('id, subject, raw, received_at')
            ->from('gmail_inbox')->where('id >', $since)->where('id <=', $latest)
            ->order_by('id', 'ASC')->limit(self::LIMIT)->get()->result();
        $candidates = [];
        foreach ($rows as $row) {
            $result['cursor'] = (int)$row->id;
            if (!self::recent((string)$row->received_at)) continue;
            $raw = json_decode((string)$row->raw, true);
            // Hanya hasil pemeriksaan pesan lengkap, jangan gunakan snippet sebagai cadangan.
            $event = $raw['ausi_qris'] ?? null;
            if (!is_int($event['amount'] ?? null) || $event['amount'] < 1 || $event['amount'] > 2147483647
                || !is_string($event['key'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $event['key'])) continue;
            $headers = $raw['payload']['headers'] ?? null;
            if (!is_array($headers) || !self::trusted($headers, (string)$row->subject)) continue;
            $event['time'] = $row->received_at;
            $candidates[$event['key']] = $event;
        }
        if (count($rows) < self::LIMIT) $result['cursor'] = $latest;
        if (!$candidates) return $result;

        $amounts = array_unique(array_column($candidates, 'amount'));
        $matches = [];
        // Grand total sudah termasuk kode unik, voucher dan ongkir. Jangan hitung ulang.
        foreach (['pos'=>['pesanan','paid_method'], 'billiard'=>['pesanan_billiard','metode_bayar']] as $source=>[$table,$method]) {
            $statuses = $source === 'pos' ? ['verifikasi'] : ['verifikasi','menunggu_bayar'];
            $orders = $db->select('grand_total, created_at')->from($table)
                ->where($method, 'qris')->where_in('status', $statuses)
                ->where_in('grand_total', $amounts)->get()->result();
            foreach ($orders as $order) $matches[$order->grand_total][] = [$source, $order->created_at];
        }
        usort($candidates, fn($a,$b) => strcmp($a['time'], $b['time']));
        foreach ($candidates as $event) {
            $orders = $matches[$event['amount']] ?? [];
            if (count($orders) !== 1) continue;
            [[$source, $created]] = $orders;
            if (!$created || $created > $event['time'] || ($source === 'billiard' && !$canBilliard)) continue;
            $result['events'][] = ['key'=>$event['key'], 'amount'=>$event['amount'], 'source'=>$source];
        }
        return $result;
    }
}
