<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_produk extends CI_Model {
    private function _like_ci_group(string $q)
{
    $esc = $this->db->escape_like_str($q);   // escape % _
    $pat = $this->db->escape('%'.$esc.'%');  // tambahin wildcard + quotenya

    $this->db->group_start()
        ->where("p.nama COLLATE utf8mb4_unicode_ci LIKE {$pat}", null, false)
        ->or_where("kp.nama COLLATE utf8mb4_unicode_ci LIKE {$pat}", null, false)
        ->or_where("kps.nama COLLATE utf8mb4_unicode_ci LIKE {$pat}", null, false)
        ->or_where("p.kata_kunci COLLATE utf8mb4_unicode_ci LIKE {$pat}", null, false)
    ->group_end();
}

    public function __construct(){ parent::__construct(); }

    /** Ambil daftar kategori aktif untuk filter */
    public function get_categories(){
        $this->db->reset_query();
        return $this->db->order_by('nama','ASC')
            ->get_where('kategori_produk', ['is_active'=>1])->result();
    }

    /** Hitung total produk utk pagination */
    public function count_products($filters = []){
        $this->db->reset_query();   
        $this->_base_filters($filters);
        return $this->db->count_all_results();
    }

    /** Ambil produk dengan filter + sort + limit */
    public function get_products($filters = [], $limit = 12, $offset = 0, $sort = 'random'){
        $this->db->reset_query();   
        $this->_base_select();
        $this->_apply_filters($filters);
        $this->_apply_sort($sort, $filters); // <- kirim $filters untuk seed
        $this->db->limit((int)$limit, (int)$offset);
        return $this->db->get()->result();
    }
// di controller (mis. Admin_produk / Front_produk), tambahkan:
private function _has_col($table, $col){ 
    return $this->db->field_exists($col, $table); 
}

private function _apply_trending_window($filters){
    if (empty($filters['trending'])) return;

    // jika kolom belum ada → jangan pakai filter trending (hindari 500)
    if (!$this->_trending_columns_ready()) {
        log_message('debug', 'Trending skipped: columns missing');
        return;
    }

    $min  = isset($filters['trend_min'])  ? (float)$filters['trend_min']  : 1.0;
    $days = isset($filters['trend_days']) ? (int)$filters['trend_days']   : 14;
    $cutoff = date('Y-m-d H:i:s', time() - ($days * 86400));

    // $this->db->where('COALESCE(p.terlaris_score,0) >= '.(float)$min, null, false);
    $this->db->where('p.terlaris_score >=', (float)$min);


    $cut = $this->db->escape($cutoff);
    $this->db->where("( (p.terlaris_score_updated_at IS NOT NULL AND p.terlaris_score_updated_at >= {$cut})
                        OR (p.terlaris_score_updated_at IS NULL AND p.created_at >= {$cut}) )", null, false);
}

    /** Detail by slug */
    public function get_by_slug($slug){
        $this->db->reset_query();   
        $this->_base_select();
        $this->db->where('p.link_seo', $slug);
        $this->db->where('p.is_active', 1);
        return $this->db->get()->row();
    }
public function get_reviews($produk_id, $limit = 3, $offset = 0){
    return $this->db->select('pr.stars, pr.nama, pr.review, COALESCE(pr.review_at, pr.created_at) AS ts', false)
        ->from('produk_rating pr')
        ->where('pr.produk_id', (int)$produk_id)
        ->where("pr.review IS NOT NULL AND TRIM(pr.review) <> ''", null, false)
        ->order_by('COALESCE(pr.review_at, pr.created_at)', 'DESC', false)
        ->limit((int)$limit, (int)$offset)
        ->get()->result();
}

public function count_reviews($produk_id){
    return (int)$this->db->from('produk_rating pr')
        ->where('pr.produk_id', (int)$produk_id)
        ->where("pr.review IS NOT NULL AND TRIM(pr.review) <> ''", null, false)
        ->count_all_results();
}


    // ================== helpers ==================
  private function _base_select(){
    $this->db->from('produk p');

    // fields utama produk
    $this->db->select('p.*');

    // join kategori
    $this->db->join('kategori_produk kp', 'kp.id = p.kategori_id', 'left');
    $this->db->select('kp.nama AS kategori_nama');
    if ($this->_has_col('kategori_produk','slug')) {
        $this->db->select('kp.slug AS kategori_slug');
    } else {
        $this->db->select('NULL AS kategori_slug', false);
    }

    // join sub-kategori
    $this->db->join('kategori_produk_sub kps', 'kps.id = p.sub_kategori_id', 'left');
    $this->db->select('kps.nama AS sub_nama');
    if ($this->_has_col('kategori_produk_sub','slug')) {
        $this->db->select('kps.slug AS sub_slug');
    } else {
        $this->db->select('NULL AS sub_slug', false);
    }

    // alias kompatibilitas lama
    $this->db->select('COALESCE(p.terlaris,0) AS sold_all',  false);
    $this->db->select('COALESCE(p.terlaris,0) AS sold',      false);
    $this->db->select('COALESCE(p.terlaris,0) AS sold_month',false);
}


    private function _base_filters($filters){
    $this->db->from('produk p');
    $this->db->join('kategori_produk kp', 'kp.id = p.kategori_id', 'left');
    $this->db->join('kategori_produk_sub kps', 'kps.id = p.sub_kategori_id', 'left');

    $this->db->where('p.is_active', 1);
    $this->db->where('(kp.is_active IS NULL OR kp.is_active = 1)');
    $this->db->where('(kps.is_active IS NULL OR kps.is_active = 1)');
     // ===============================
    // 🔹 FILTER KATEGORI (FIX FINAL)
    // ===============================
    if (!empty($filters['kategori'])) {
        // Jika user klik kategori tertentu (termasuk kategori 3)
        $this->db->where('p.kategori_id', (int)$filters['kategori']);
    } else {
        // Default: hanya kategori publik (1 & 2)
        $this->db->where_in('p.kategori_id', [1, 2]);
    }

    // Keyword
  if (!empty($filters['q'])){
    $this->_like_ci_group(trim($filters['q']));
}


    // Recommended
   // ===== Recommended =====
$isRec = !empty($filters['recomended']); // param bernama 'recomended' (1 'm')
if ($isRec) {
    // fallback aman: pilih kolom yang ada di DB
    if ($this->db->field_exists('recomended', 'produk')) {
        $this->db->where('p.recomended', 1);
    } elseif ($this->db->field_exists('recommended', 'produk')) {
        $this->db->where('p.recommended', 1);
    } else {
        // kalau dua-duanya tidak ada, paksa 0 hasil (hindari error)
        $this->db->where('1=0', null, false);
    }
}


    // Kategori/Sub (skip saat recommended)
   // Kategori/Sub (skip saat recommended)
if (!$isRec && !empty($filters['kategori'])){
    $k = (string)$filters['kategori'];
    if (ctype_digit($k)) {
        $this->db->where('p.kategori_id', (int)$k);
    } else if ($this->_has_col('kategori_produk','slug')) {
        $this->db->where('kp.slug', $k);
    } else {
        // fallback: cari berdasarkan nama kategori
        $this->db->like('kp.nama', $k);
    }
}

if (!$isRec && !empty($filters['sub_kategori'])){
    $s = (string)$filters['sub_kategori'];
    if (ctype_digit($s)) {
        $this->db->where('p.sub_kategori_id', (int)$s);
    } else if ($this->_has_col('kategori_produk_sub','slug')) {
        $this->db->where('kps.slug', $s);
    } else {
        // fallback: cari berdasarkan nama sub-kategori
        $this->db->like('kps.nama', $s);
    }
}


    if (!empty($filters['sold_out'])){
        $this->db->where('p.stok', 0);
    }
 if (!$isRec && !empty($filters['tipe'])) {
        $t = (string)$filters['tipe'];
        if ($this->db->field_exists('tipe', 'produk')) {
            $this->db->where('p.tipe', $t);
        }
    }
    // 🔥 Trending window (tambahkan di base_filters juga!)
    // if (!empty($filters['trending'])) {
    //     $min  = isset($filters['trend_min'])  ? (float)$filters['trend_min']  : 1.0;
    //     $days = isset($filters['trend_days']) ? (int)$filters['trend_days']   : 14;

    //     $this->db->where('COALESCE(p.terlaris_score,0) >= '.(float)$min, null, false);
    //     $this->db->where(
    //         '(TIMESTAMPDIFF(DAY, COALESCE(p.terlaris_score_updated_at, p.created_at), NOW()) <= '.(int)$days.')',
    //         null,
    //         false
    //     );
    // }
    // 🔥 Trending window (aman, auto-skip kalau kolom belum ada)
$this->_apply_trending_window($filters);

}
private function _trending_columns_ready(): bool
{
    return $this->db->field_exists('terlaris_score', 'produk')
        && $this->db->field_exists('terlaris_score_updated_at', 'produk');
}



    private function _apply_filters($filters){
    $this->db->where('p.is_active', 1);
    $this->db->where('(kp.is_active IS NULL OR kp.is_active = 1)');
    $this->db->where('(kps.is_active IS NULL OR kps.is_active = 1)');

 // ===============================
    // 🔹 FILTER KATEGORI (FIX FINAL)
    // ===============================
    if (!empty($filters['kategori'])) {
        // Jika user klik kategori tertentu (termasuk kategori 3)
        $this->db->where('p.kategori_id', (int)$filters['kategori']);
    } else {
        // Default: hanya kategori publik (1 & 2)
        $this->db->where_in('p.kategori_id', [1, 2]);
    }

    // ===== Keyword =====
 // ===== Keyword =====
if (!empty($filters['q'])){
    $this->_like_ci_group(trim($filters['q']));
}



    // ===== Recommended =====
    // ===== Recommended =====
$isRec = !empty($filters['recomended']); // param bernama 'recomended' (1 'm')
if ($isRec) {
    // fallback aman: pilih kolom yang ada di DB
    if ($this->db->field_exists('recomended', 'produk')) {
        $this->db->where('p.recomended', 1);
    } elseif ($this->db->field_exists('recommended', 'produk')) {
        $this->db->where('p.recommended', 1);
    } else {
        // kalau dua-duanya tidak ada, paksa 0 hasil (hindari error)
        $this->db->where('1=0', null, false);
    }
}


    // ===== Kategori/Sub (di-skip bila recommended aktif) =====
  // ===== Kategori/Sub (di-skip bila recommended aktif) =====
if (!$isRec && !empty($filters['kategori'])){
    $k = (string)$filters['kategori'];
    if (ctype_digit($k)) {
        $this->db->where('p.kategori_id', (int)$k);
    } else if ($this->_has_col('kategori_produk','slug')) {
        $this->db->where('kp.slug', $k);
    } else {
        // fallback: cari berdasarkan nama kategori
        $this->db->like('kp.nama', $k);
    }
}

if (!$isRec && !empty($filters['sub_kategori'])){
    $s = (string)$filters['sub_kategori'];
    if (ctype_digit($s)) {
        $this->db->where('p.sub_kategori_id', (int)$s);
    } else if ($this->_has_col('kategori_produk_sub','slug')) {
        $this->db->where('kps.slug', $s);
    } else {
        // fallback: cari berdasarkan nama sub-kategori
        $this->db->like('kps.nama', $s);
    }
}

    // ===== Sold out =====
    if (!empty($filters['sold_out'])){
        $this->db->where('p.stok', 0);
    }
 if (!$isRec && !empty($filters['tipe'])) {
        $t = (string)$filters['tipe'];
        if ($this->db->field_exists('tipe', 'produk')) {
            $this->db->where('p.tipe', $t);
        }
    }

    // // ===== Trending window (opsional, aktif jika filters['trending']) =====
    // if (!empty($filters['trending'])) {
    //     $min  = isset($filters['trend_min'])  ? (float)$filters['trend_min']  : 1.0;  // skor min
    //     $days = isset($filters['trend_days']) ? (int)$filters['trend_days']   : 14;   // jendela hari

    //     // skor minimal (pakai raw supaya fungsi COALESCE tidak di-backtick)
    //     $this->db->where('COALESCE(p.terlaris_score,0) >= '.(float)$min, null, false);

    //     // hanya yang skornya diupdate dalam <= $days hari terakhir
    //     $this->db->where(
    //         '(TIMESTAMPDIFF(DAY, COALESCE(p.terlaris_score_updated_at, p.created_at), NOW()) <= '.(int)$days.')',
    //         null,
    //         false
    //     );
    // }
    // ===== Trending window (aman, auto-skip) =====
$this->_apply_trending_window($filters);

}



    private function _apply_sort($sort, $filters = []){
    switch ($sort) {
        case 'random':
            // random deterministik berbasis seed
            $seed = isset($filters['rand_seed']) && $filters['rand_seed'] !== ''
                ? (string)$filters['rand_seed'] : date('Ymd');
            $seed_sql = $this->db->escape_str($seed);

            // $this->db->order_by("CRC32(CONCAT(p.id,'-{$seed_sql}'))", 'ASC', false);
            $this->db->order_by("MD5(CONCAT(p.id,'-{$seed_sql}'))", 'ASC', false);
            $this->db->order_by('p.id','DESC'); // fallback stabil
            break;

            case 'bestseller':
    // Terlaris sepanjang waktu (stabil)
            $this->db->order_by('p.terlaris','DESC');
            $this->db->order_by('p.created_at','DESC');
            $this->db->order_by('p.id','DESC');
            break;

case 'trending':
    if (!$this->_trending_columns_ready()){
        $this->db->order_by('p.terlaris','DESC');
        $this->db->order_by('p.created_at','DESC');
        $this->db->order_by('p.id','DESC');
        break;
    }
    // pakai kolom langsung (tanpa COALESCE) biar index kepakai
    $this->db->order_by('p.terlaris_score','DESC');  // << ini yang dimaksud
    $this->db->order_by('p.terlaris','DESC');
    $this->db->order_by('p.created_at','DESC');
    $this->db->order_by('p.id','DESC');
    break;




        case 'price_low':
            $this->db->order_by('p.harga','ASC');  break;

        case 'price_high':
            $this->db->order_by('p.harga','DESC'); break;

        case 'sold_out':
            $this->db->order_by('p.nama','ASC');   break;

        case 'new':
        default:
            $this->db->order_by('p.created_at','DESC');
            $this->db->order_by('p.id','DESC');
    }
}

    public function get_order_with_items($id){
        $order = $this->db->get_where('pesanan',['id'=>(int)$id])->row();
        if (!$order) return null;
        $items = $this->db->select('pi.*, p.gambar, p.link_seo as slug')
                          ->from('pesanan_item pi')
                          ->join('produk p','p.id=pi.produk_id','left')
                          ->where('pi.pesanan_id',(int)$id)
                          ->order_by('pi.id','ASC')->get()->result();
        $total = 0;
        foreach($items as $it){ $total += (int)$it->subtotal; }
        return ['order'=>$order,'items'=>$items,'total'=>$total];
    }

// di model pm (mis: Produk_model / Produk_model_front)
public function get_bestseller_rank_map($minTerlaris = 40, $limit = 500){
    $rows = $this->db->select('id, terlaris')
        ->from('produk')
        ->where('terlaris >=', (int)$minTerlaris)
        ->order_by('terlaris', 'DESC')
        ->order_by('id', 'ASC')   // tie-breaker supaya stabil
        ->limit((int)$limit)
        ->get()->result();

    $map = [];
    $rank = 1;
    foreach ($rows as $r){
        $map[(int)$r->id] = $rank++;
    }
    return $map;
}


}
