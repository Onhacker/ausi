<link href="<?= base_url('assets/admin/datatables/css/dataTables.bootstrap4.min.css'); ?>" rel="stylesheet" type="text/css"/>
<?php $is_admin_pos_riwayat = ($this->session->userdata('admin_username') === 'admin'); ?>

<style>
  #table_pos_paid .paid-check-wrap{
    display:inline-flex;
    align-items:center;
    gap:8px;
    min-width:58px;
  }
  #table_pos_paid .row-check-paid{
    width:16px;
    height:16px;
    cursor:pointer;
  }
  #table_pos_paid .row-check-paid:disabled{
    cursor:not-allowed;
  }
  #check-all-paid{
    width:16px;
    height:16px;
    vertical-align:middle;
    cursor:pointer;
  }
</style>

<div class="container-fluid">
  <div class="row">
 <!--    <div class="col-12">
    <div class="page-title-box">
      <div class="page-title-right">
        <ol class="breadcrumb m-0">
          <li class="breadcrumb-item active"><?= $subtitle; ?></li>
        </ol>
      </div>
      <h4 class="page-title"><?= $title; ?></h4>
    </div>
  </div> -->
</div>

  <!-- ===== FILTER BARU ===== -->
  <div class="card">
    <div class="card-body">
       <h4 class="header-title"><?= $title; ?></h4>
      <div class="form-row">
        <div class="form-group col-md-2">
          <label class="mb-1">Periode</label>
          <select id="preset" class="form-control form-control-sm">
            <option value="today">Hari ini</option>
            <option value="yesterday">Kemarin</option>
            <option value="this_week">Minggu ini</option>
            <option value="this_month">Bulan ini</option>
            <option value="range">Rentang Tanggal</option>
          </select>
        </div>

        <div class="form-group col-md-3">
          <label class="mb-1" for="dt_from">Dari (Tanggal & Jam)</label>
          <input type="datetime-local" id="dt_from" class="form-control form-control-sm">
        </div>

        <div class="form-group col-md-3">
          <label class="mb-1" for="dt_to">Sampai (Tanggal & Jam)</label>
          <input type="datetime-local" id="dt_to" class="form-control form-control-sm">
        </div>

        <div class="form-group col-md-2">
          <label class="mb-1">Metode Pembayaran</label>
          <select id="metode" class="form-control form-control-sm">
            <option value="all">Semua</option>
            <option value="cash">Cash</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
          </select>
        </div>

        <div class="form-group col-md-2">
          <label class="mb-1">Mode</label>
          <select id="mode" class="form-control form-control-sm">
            <option value="all">Semua</option>
            <option value="walkin">Walk-in</option>
            <option value="dinein">Dine-in</option>
            <option value="delivery">Delivery</option>
          </select>
        </div>
<div class="form-group col-12 d-flex flex-wrap align-items-center justify-content-end btn-wrap">
  <button type="button" class="btn btn-primary btn-sm mb-2 mr-2" id="btn-apply">
    <span class="btn-label"><i class="fe-filter"></i></span> Lihat
  </button>

  <button type="button" class="btn btn-secondary btn-sm mb-2 mr-2" id="btn-reset">
    <i class="fe-rotate-ccw"></i> Reset Form
  </button>

  <?php if ($is_admin_pos_riwayat): ?>
  <button type="button" class="btn btn-danger btn-sm mb-2 mr-2" id="btn-delete-selected" disabled>
    <i class="fe-trash-2"></i> Hapus
  </button>
  <?php endif; ?>

  <button type="button" onclick="reload_pos_paid('user')" class="btn btn-warning mb-2 btn-sm">
    <span class="btn-label"><i class="fe-refresh-ccw"></i></span> Refresh Data
  </button>
</div>

      </div>
    </div>
  </div>
  <!-- ===== /FILTER BARU ===== -->

  <div class="card"><div class="card-body">
    <table id="table_pos_paid" class="table table-striped table-bordered w-100">
      <thead>
        <tr>
          <th width="8%">
            <span>No.</span>
            <?php if ($is_admin_pos_riwayat): ?>
              <input type="checkbox" id="check-all-paid" class="ml-1" title="Pilih semua cash di halaman ini">
            <?php endif; ?>
          </th>
          <th>Nomor</th>
          <th>Mode</th>
          <th>Meja / Nama</th>
          <th>Pembayaran Diterima</th>
          <th>Subtotal</th>
          <th>Grand Total</th>
          <th>Metode</th>
        </tr>
      </thead>
    </table>
  </div></div>
</div>

<!-- Modal Detail -->
<div id="pos-paid-detail-modal" class="modal fade" tabindex="-1" role="dialog" data-backdrop="static" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="mymodal-title">Detail Riwayat</h4>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
      </div>
      <div class="modal-body" id="detail-body"><div class="text-center text-muted py-5">Memuat…</div></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary waves-effect" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
var table=null, isReloading=false;
var IS_ADMIN_POS_RIWAYAT = <?= $is_admin_pos_riwayat ? 'true' : 'false'; ?>;
var selectedPaidIds = {};
function loader(){ if (window.Swal) Swal.fire({title:"Proses...", allowOutsideClick:false, didOpen:()=>Swal.showLoading()}); }
function close_loader(){ if (window.Swal) Swal.close(); }

function reload_pos_paid(reason='user'){
  if (!table || isReloading) return;
  isReloading = true;
  table.ajax.reload(function(){ isReloading=false; syncCheckAllPaid(); }, false);
}

function getSelectedPaidIds(){
  return Object.keys(selectedPaidIds).map(function(id){ return parseInt(id, 10); }).filter(function(id){ return id > 0; });
}

function updateBulkDeleteButton(){
  if (!IS_ADMIN_POS_RIWAYAT) return;
  var total = getSelectedPaidIds().length;
  $('#btn-delete-selected').prop('disabled', total < 1);
  $('#btn-delete-selected').html('<i class="fe-trash-2"></i> Hapus' + (total ? ' ('+total+')' : ''));
}

function syncCheckAllPaid(){
  if (!IS_ADMIN_POS_RIWAYAT) return;
  var $checks = $('#table_pos_paid tbody input.row-check-paid:not(:disabled)');
  var $checked = $checks.filter(':checked');
  $('#check-all-paid').prop('checked', $checks.length > 0 && $checked.length === $checks.length);
  updateBulkDeleteButton();
}

// ==== util tanggal lokal → input datetime-local & SQL ====
function pad(n){ return (n<10?'0':'')+n; }
function toInputValue(d){ // Date -> "YYYY-MM-DDTHH:mm"
  return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())+'T'+pad(d.getHours())+':'+pad(d.getMinutes());
}
function toSql(val, isEnd){ // "YYYY-MM-DDTHH:mm" -> "YYYY-MM-DD HH:mm:ss"
  if(!val) return '';
  var t = val.replace('T',' ');
  return t + (t.length===16 ? (isEnd ? ':59' : ':00') : '');
}
function startOfToday(){ var n=new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate(), 0,0,0); }
function endOfToday(){ var n=new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate(), 23,59,59); }
function startOfYesterday(){ var n=new Date(); n.setDate(n.getDate()-1); return new Date(n.getFullYear(), n.getMonth(), n.getDate(), 0,0,0); }
function endOfYesterday(){ var n=new Date(); n.setDate(n.getDate()-1); return new Date(n.getFullYear(), n.getMonth(), n.getDate(), 23,59,59); }
function startOfWeekMon(){ // minggu ini (mulai Senin)
  var n=new Date(); var day=n.getDay(); var diff = (day===0?-6:(1-day));
  var s=new Date(n.getFullYear(), n.getMonth(), n.getDate()+diff, 0,0,0);
  return s;
}
function startOfMonth(){ var n=new Date(); return new Date(n.getFullYear(), n.getMonth(), 1, 0,0,0); }

function applyPreset(){
  var p = $('#preset').val();
  var from, to;
  if (p==='today'){ from=startOfToday(); to=endOfToday(); }
  else if (p==='yesterday'){ from=startOfYesterday(); to=endOfYesterday(); }
  else if (p==='this_week'){ from=startOfWeekMon(); to=endOfToday(); }
  else if (p==='this_month'){ from=startOfMonth(); to=endOfToday(); }
  else { // 'range' → jangan sentuh nilai user
    return;
  }
  $('#dt_from').val(toInputValue(from));
  $('#dt_to').val(toInputValue(to));
}

$(document).ready(function(){
  // set default: Hari ini
  $('#preset').val('today');
  applyPreset();

  table = $('#table_pos_paid').DataTable({
    pageLength: 10,
    lengthMenu: [[10,25,100],[10,25,100]],
    oLanguage:{
      sProcessing:"Memuat Data...",
      sSearch:"<i class='ti-search'></i> Cari :",
      sZeroRecords:"Data tidak ditemukan",
      sLengthMenu:"Tampil _MENU_ data",
      sEmptyTable:"Belum ada data",
      sInfo:"Menampilkan _START_ - _END_ dari _TOTAL_ data",
      sInfoEmpty:"Tidak ada data",
      sInfoFiltered:"(disaring dari _MAX_ total)",
      oPaginate:{ sNext:"<i class='fe-chevrons-right'></i>", sPrevious:"<i class='fe-chevrons-left'></i>"}
    },
    processing:true, serverSide:true, scrollX:true,
    ajax:{
      url:"<?= site_url('admin_pos_riwayat/get_data') ?>",
      type:"POST",
      data:function(d){
        d.metode  = $('#metode').val() || 'all';
        d.mode    = $('#mode').val()   || 'all';
        d.dt_from = toSql($('#dt_from').val(), false);
        d.dt_to   = toSql($('#dt_to').val(), true);
      }
    },
    columns:[
      {data:"no",        orderable:false},
      {data:"nomor"},
      {data:"mode"},
      {data:"meja"},
      {data:"archived_at"},
      {data:"subtotal"},
      {data:"grand"},
      {data:"metode"}
    ],
    order: [], // biarkan model pakai default (archived_at DESC)
    rowCallback:function(row, data, displayIndex){
      var api  = this.api();
      var info = api.page.info();
      var idx  = info.start + displayIndex + 1;
      if (IS_ADMIN_POS_RIWAYAT){
        var id = parseInt((data && data.id) || 0, 10);
        var canDelete = !!(data && data.can_delete);
        var checked = selectedPaidIds[id] ? ' checked' : '';
        var disabled = canDelete ? '' : ' disabled title="Hanya transaksi cash yang bisa dihapus"';
        var checkbox = id > 0 ? '<input type="checkbox" class="row-check-paid" data-id="'+id+'"'+checked+disabled+'>' : '';
        $('td:eq(0)', row).html('<span class="paid-check-wrap">'+checkbox+'<span>'+idx+'</span></span>');
      } else {
        $('td:eq(0)', row).html(idx);
      }
    },
    createdRow:function(row,data){
      if (data && data.id){
        $(row).attr('data-id', data.id).addClass('row-link').css('cursor','pointer');
      }
    }
  });

  // klik baris => detail
  $('#table_pos_paid tbody').on('click','tr', function(e){
    if ($(e.target).closest('a,i,button,input,label').length) return;
    const id = parseInt($(this).attr('data-id')||'0',10);
    if (id>0){ show_detail(id); }
  });

  $('#table_pos_paid tbody').on('change', 'input.row-check-paid', function(){
    var id = parseInt($(this).data('id') || 0, 10);
    if (id < 1) return;
    if (this.checked) selectedPaidIds[id] = true;
    else delete selectedPaidIds[id];
    syncCheckAllPaid();
  });

  $('#check-all-paid').on('change', function(){
    var checked = this.checked;
    $('#table_pos_paid tbody input.row-check-paid:not(:disabled)').each(function(){
      var id = parseInt($(this).data('id') || 0, 10);
      $(this).prop('checked', checked);
      if (id > 0) {
        if (checked) selectedPaidIds[id] = true;
        else delete selectedPaidIds[id];
      }
    });
    updateBulkDeleteButton();
  });

  $('#table_pos_paid').on('draw.dt', function(){
    syncCheckAllPaid();
  });

  $('#btn-delete-selected').on('click', function(){
    var ids = getSelectedPaidIds();
    if (!ids.length){
      if (window.Swal) Swal.fire('Belum ada pilihan', 'Pilih minimal 1 transaksi cash untuk dihapus.', 'info');
      else alert('Pilih minimal 1 transaksi cash untuk dihapus.');
      return;
    }

    var doDelete = function(){
      loader();
      $('#btn-delete-selected').prop('disabled', true);
      $.ajax({
        url:"<?= site_url('admin_pos_riwayat/hapus_data') ?>",
        type:"POST",
        data:{id:ids},
        dataType:"json"
      })
      .done(function(r){
        close_loader();
        if (!r || !r.success){
          Swal.fire((r && r.title) || 'Gagal', (r && r.pesan) || 'Data gagal dihapus', 'error');
          updateBulkDeleteButton();
          return;
        }
        selectedPaidIds = {};
        Swal.fire(r.title || 'Berhasil', r.pesan || 'Data berhasil dihapus', 'success');
        reload_pos_paid('delete');
      })
      .fail(function(xhr){
        close_loader();
        var pesan = 'Terjadi kendala jaringan/server.';
        if (xhr && xhr.responseJSON && xhr.responseJSON.pesan) pesan = xhr.responseJSON.pesan;
        Swal.fire('Error', pesan, 'error');
        updateBulkDeleteButton();
      });
    };

    if (window.Swal){
      Swal.fire({
        title:'Hapus transaksi terpilih?',
        text: ids.length+' transaksi cash akan dihapus permanen.',
        icon:'warning',
        showCancelButton:true,
        confirmButtonColor:'#d33',
        confirmButtonText:'Ya, hapus',
        cancelButtonText:'Batal'
      }).then(function(r){ if (r.isConfirmed) doDelete(); });
    } else if (confirm('Hapus '+ids.length+' transaksi cash?')) {
      doDelete();
    }
  });

  // events filter
  $('#preset').on('change', applyPreset);
  $('#btn-apply').on('click', function(){
    selectedPaidIds = {};
    updateBulkDeleteButton();
    reload_pos_paid('apply');
  });
  $('#btn-reset').on('click', function(){
    $('#preset').val('today');
    applyPreset();
    $('#metode').val('all');
    $('#mode').val('all');
    selectedPaidIds = {};
    updateBulkDeleteButton();
    reload_pos_paid('reset');
  });
});

/* ========= Detail ========= */
function show_detail(id){
  loader();
  $.getJSON("<?= site_url('admin_pos_riwayat/detail/') ?>"+id)
    .done(function(r){
      close_loader();
      if (!r.success){ Swal.fire(r.title||'Gagal', r.pesan||'Tidak bisa memuat detail', 'error'); return; }
      $('.mymodal-title').text(r.title || 'Detail');
      $('#detail-body').html(r.html || '-');
      $('#pos-paid-detail-modal').modal('show');
    })
    .fail(function(){ close_loader(); Swal.fire("Error","Gagal mengambil detail","error"); });
}
</script>
