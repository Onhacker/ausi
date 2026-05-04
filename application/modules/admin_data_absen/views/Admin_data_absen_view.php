<style>
  .filter-card .form-control{
    height:38px !important;
    color:#495057 !important;
    background:#fff !important;
    border:1px solid #ced4da !important;
    border-radius:6px !important;
    width:100% !important;
    display:block !important;
  }

  .filter-card label{
    display:block !important;
    width:100% !important;
    font-weight:600;
    color:#6c757d !important;
    margin-bottom:6px !important;
  }

  .filter-card select.form-control{
    appearance:auto !important;
    -webkit-appearance:menulist !important;
    min-width:100% !important;
    max-width:100% !important;
    padding:6px 12px !important;
  }

  .filter-actions{
    display:flex;
    justify-content:flex-end;
    align-items:center;
    gap:.4rem;
    flex-wrap:wrap;
  }

  .filter-actions .btn{
    height:38px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:4px;
    white-space:nowrap;
  }

  div.dataTables_wrapper div.dataTables_filter{
    text-align:right !important;
  }

  div.dataTables_wrapper div.dataTables_filter label{
    display:inline-flex !important;
    align-items:center;
    justify-content:flex-end;
    gap:.5rem;
    margin-bottom:.5rem;
    font-weight:600;
    color:#6c757d;
  }

  div.dataTables_wrapper div.dataTables_filter input{
    width:260px !important;
    height:38px;
    margin-left:.35rem;
    border-radius:6px;
    border:1px solid #ced4da;
    padding:6px 12px;
  }

  .absen-foto-link{
    display:inline-block;
    margin-right:3px;
  }

  table.dataTable td{
    vertical-align:middle!important;
  }

  .modal-detail-absen .swal2-html-container{
    margin:0!important;
    text-align:left!important;
  }

  @media (max-width: 767.98px){
    .filter-actions{
      justify-content:flex-start;
    }

    .filter-actions .btn{
      flex:1 1 auto;
    }

    div.dataTables_wrapper div.dataTables_filter{
      text-align:left !important;
      margin-top:.5rem;
    }

    div.dataTables_wrapper div.dataTables_filter label{
      width:100%;
      justify-content:flex-start;
      display:block !important;
    }

    div.dataTables_wrapper div.dataTables_filter input{
      width:100% !important;
      margin-left:0;
      margin-top:.35rem;
    }
  }
</style>

<div class="container-fluid">
  <div class="row">
    <div class="col-12">
      <div class="page-title-box">
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><?= htmlspecialchars($title) ?></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($subtitle) ?></li>
          </ol>
        </div>
        <h4 class="page-title"><?= htmlspecialchars($subtitle) ?></h4>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card filter-card shadow-sm">
        <div class="card-body">

          <div class="row align-items-end">
            <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
              <label class="small mb-1">Tanggal Mulai</label>
              <input type="date" id="date_from" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
              <label class="small mb-1">Tanggal Selesai</label>
              <input type="date" id="date_to" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
              <label for="status" class="small mb-1">Status</label>
              <select id="status" name="status" class="form-control">
                <option value="all">Semua Status</option>
                <option value="hadir">Hadir</option>
                <option value="lengkap">Lengkap</option>
                <option value="belum_checkout">Belum Checkout</option>
                <option value="terlambat">Terlambat</option>
                <option value="pulang_cepat">Pulang Cepat</option>
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="cuti">Cuti</option>
                <option value="alpha">Alpha</option>
              </select>
            </div>

            <div class="col-lg-5 col-md-12 mb-2">
              <label class="small mb-1 d-none d-lg-block">&nbsp;</label>
              <div class="filter-actions">
                <button type="button" id="btnFilter" class="btn btn-primary">
                  <i class="fe-search"></i> Tampilkan
                </button>

                <button type="button" id="btnReset" class="btn btn-outline-secondary">
                  <i class="fe-refresh-cw"></i> Reset
                </button>

                <button type="button" id="btnCetak" class="btn btn-danger">
                  <i class="fe-printer"></i> Cetak
                </button>
              </div>
            </div>
          </div>

          <div class="alert alert-info mb-0 mt-2 py-2">
            <small>
              <b>Info:</b> tombol cetak akan mencetak laporan berdasarkan filter tanggal, status, dan pencarian yang aktif.
            </small>
          </div>

        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">

          <div class="table-responsive">
            <table id="tbl_absen" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
              <thead>
                <tr>
                  <th style="width:40px">No</th>
                  <th>Tanggal</th>
                  <th>Karyawan</th>
                  <th>Masuk</th>
                  <th>Pulang</th>
                  <th>Durasi</th>
                  <th>Status</th>
                  <th>Foto</th>
                  <th style="width:90px">Aksi</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
let table_absen;

function getFilters(){
  return {
    date_from: $('#date_from').val() || '',
    date_to  : $('#date_to').val() || '',
    status   : $('#status').val() || 'all',
    q        : $('.dataTables_filter input[type="search"]').val() || ''
  };
}

function reload_absen(){
  if (table_absen) table_absen.ajax.reload(null, true);
}

function buildCetakUrl(){
  const f = getFilters();
  const params = new URLSearchParams();

  params.set('date_from', f.date_from);
  params.set('date_to', f.date_to);
  params.set('status', f.status);
  params.set('q', f.q);

  return "<?= site_url('admin_data_absen/cetak') ?>?" + params.toString();
}

$(document).ready(function(){
  table_absen = $('#tbl_absen').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    order: [[1, 'desc']],

    dom:
      "<'row mb-2 align-items-center'<'col-sm-6'l><'col-sm-6'f>>" +
      "<'row'<'col-sm-12'tr>>" +
      "<'row mt-2 align-items-center'<'col-sm-5'i><'col-sm-7'p>>",

    ajax: {
      url: "<?= site_url('admin_data_absen/get_data') ?>",
      type: "POST",
      data: function(d){
        const f = getFilters();

        d.date_from = f.date_from;
        d.date_to   = f.date_to;
        d.status    = f.status;

        // search bawaan DataTables tetap dipakai
        d.q = d.search && d.search.value ? d.search.value : f.q;
      }
    },

    columns: [
      {
        data:'no',
        orderable:false,
        searchable:false,
        render:function(data,type,row,meta){
          return meta.row + meta.settings._iDisplayStart + 1;
        }
      },
      {data:'tanggal'},
      {data:'karyawan'},
      {data:'jam_masuk'},
      {data:'jam_pulang'},
      {data:'durasi'},
      {data:'status'},
      {data:'foto', orderable:false, searchable:false},
      {data:'aksi', orderable:false, searchable:false}
    ],

    language: {
      processing: 'Memuat data...',
      search: 'Cari:',
      lengthMenu: 'Tampilkan _MENU_ data',
      info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
      infoEmpty: 'Tidak ada data',
      zeroRecords: 'Data tidak ditemukan',
      paginate: {
        first:'Pertama',
        last:'Terakhir',
        next:'Berikutnya',
        previous:'Sebelumnya'
      }
    }
  });

  $('#btnFilter').on('click', function(){
    reload_absen();
  });

  $('#btnReset').on('click', function(){
    $('#date_from').val('<?= date('Y-m-01') ?>');
    $('#date_to').val('<?= date('Y-m-d') ?>');
    $('#status').val('all');

    if (table_absen) {
      table_absen.search('');
      table_absen.ajax.reload(null, true);
    }
  });

  $('#btnCetak').on('click', function(){
    window.open(buildCetakUrl(), '_blank');
  });

  $('#date_from, #date_to, #status').on('change', function(){
    reload_absen();
  });
});

function show_detail(id){
  if (typeof loader === 'function') loader();

  $.getJSON("<?= site_url('admin_data_absen/detail/') ?>" + id)
    .done(function(res){
      if (typeof close_loader === 'function') close_loader();

      if (!res || !res.success) {
        Swal.fire(res?.title || 'Gagal', res?.pesan || 'Data tidak ditemukan', 'error');
        return;
      }

      Swal.fire({
        title: res.title || 'Detail Absensi',
        html: res.html,
        width: 900,
        customClass: {
          popup: 'modal-detail-absen'
        },
        showCancelButton: true,
        confirmButtonText: '<i class="fe-printer"></i> Cetak Detail',
        cancelButtonText: 'Tutup',
        reverseButtons: true
      }).then(function(r){
        if (r.isConfirmed) {
          window.open("<?= site_url('admin_data_absen/cetak_detail/') ?>" + id, '_blank');
        }
      });
    })
    .fail(function(xhr){
      if (typeof close_loader === 'function') close_loader();

      Swal.fire('Error', xhr.responseText || 'Gagal mengambil detail', 'error');
    });
}
</script>