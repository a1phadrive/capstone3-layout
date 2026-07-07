<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"') ?>

<?= form_hidden('username', session()->get('username')) ?>

<?= form_input([
    'type' => 'hidden', 
    'name' => 'total_harga', 
    'id' => 'total_harga']) ?>

<div class="col-12">
    <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'     => 'nama',
        'id'       => 'nama',
        'class'    => 'form-control',
        'value'    => session()->get('username'),
        'readonly' => true]) ?>
</div>
<div class="col-12">
    <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'  => 'alamat',
        'id'    => 'alamat',
        'class' => 'form-control']) ?>
</div> 
<div class="col-12"> 
    <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
    <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
</div>
<div class="col-12"> 
    <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?> 
    <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
</div>
<div class="col-12">
    <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'     => 'ongkir',
        'id'       => 'ongkir',
        'class'    => 'form-control',
        'readonly' => true]) ?>
</div>
<div class="col-12">
    <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'        => 'kupon_code',
        'id'          => 'kupon_code',
        'class'       => 'form-control',
        'placeholder' => 'Masukkan kode kupon (opsional)']) ?>
    <small class="text-muted">Tersedia: <?= implode(', ', $daftar_kupon ?? []) ?></small>
</div>
<div class="col-12">
    <?= form_submit(
        'submit',
        'Buat Pesanan',
        ['class' => 'btn btn-primary']) ?>
</div>

<?= form_close() ?> 
    </div>

    <div class="col-lg-6">
        <table class="table">
  <thead>
      <tr>
          <th scope="col">Nama</th>
          <th scope="col">Harga</th>
          <th scope="col">Jumlah</th>
          <th scope="col">Sub Total</th>
      </tr>
  </thead>
  <tbody>
      <?php 
      if (!empty($items)) :
          foreach ($items as $index => $item) :
      ?>
              <tr>
                  <td><?= $item['name'] ?></td>
                  <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                  <td><?= $item['qty'] ?></td>
                  <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
              </tr>
      <?php
          endforeach;
      endif;
      ?>
<tr>
          <td colspan="2"></td>
          <td>Subtotal</td>
          <td><?= number_to_currency($total, 'IDR') ?></td>
      </tr>
      <tr class="text-danger">
          <td colspan="2"></td>
          <td>Diskon Kupon</td>
          <td><span id="diskon_kupon">-IDR 0</span></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>PPN (12%)</td>
          <td><span id="ppn"><?= number_to_currency(0, 'IDR') ?></span></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>Biaya Admin</td>
          <td><span id="biaya_admin"><?= number_to_currency(0, 'IDR') ?></span></td>
      </tr>
      <tr class="text-success fw-bold">
          <td colspan="2"></td>
          <td>Subtotal (+PPN+Admin-Kupon)</td>
          <td><span id="subtotal_penyesuaian"><?= number_to_currency($total, 'IDR') ?></span></td>
      </tr>
      <tr class="fw-bold">
          <td colspan="2"></td>
          <td>Grand Total (incl. Ongkir)</td>
          <td><span id="total"><?= number_to_currency($total, 'IDR') ?></span></td>
      </tr>
  </tbody>
</table>
    </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    let subtotal = <?= $total ?>;

    // daftar kupon yang berlaku (harus sinkron dengan app/Helpers/TransaksiHelper.php)
    const daftarKupon = {
        'HEMAT20': 0.20,
        'HEMAT30': 0.30,
        'MEMBER25': 0.25
    };

    function formatIDR(angka) {
        return `IDR ${Math.round(angka).toLocaleString('id-ID')}`;
    }

    function hitungBiayaAdmin(totalHarga) {
        let tarif;
        if (totalHarga <= 15000000) {
            tarif = 0.005;
        } else if (totalHarga <= 35000000) {
            tarif = 0.007;
        } else {
            tarif = 0.009;
        }
        return totalHarga * tarif;
    }

    function hitungDiskonKupon(totalHarga, kodeKupon) {
        const kode = (kodeKupon || '').trim().toUpperCase();
        if (!kode || !daftarKupon.hasOwnProperty(kode)) {
            return 0;
        }
        return totalHarga * daftarKupon[kode];
    }

    function hitungTotal() {
        let kodeKupon = $("#kupon_code").val();

        let ppn = subtotal * 0.12;
        let biayaAdmin = hitungBiayaAdmin(subtotal);
        let diskonKupon = hitungDiskonKupon(subtotal, kodeKupon);

        let subtotalPenyesuaian = subtotal - diskonKupon + ppn + biayaAdmin;
        let total = subtotalPenyesuaian + ongkir;

        $("#ongkir").val(ongkir);
        $("#ppn").text(formatIDR(ppn));
        $("#biaya_admin").text(formatIDR(biayaAdmin));
        $("#diskon_kupon").text(`-${formatIDR(diskonKupon)}`);
        $("#subtotal_penyesuaian").text(formatIDR(subtotalPenyesuaian));
        $("#total").text(formatIDR(total));
        $("#total_harga").val(total);
    }

    $("#kupon_code").on('input', function() {
        hitungTotal();
    });

    hitungTotal();

	$('#kelurahan').select2({
	    placeholder: 'Cari daerah tujuan',
	    minimumInputLength: 3, 
        ajax: {
    url: '<?= site_url('ajax/destinations') ?>',
    dataType: 'json',
    delay: 300,
    data: function(params) {
        return {
            q: params.term
        };
    },
    processResults: function(data) {
        return data;
    },
    cache: true
    }
	});

    $("#kelurahan").on('change', function () {
        let id_kelurahan = $(this).val();

        $("#layanan").empty();
        ongkir = 0;
        hitungTotal(); 
        $.ajax({
        url: "<?= site_url('ajax/costs') ?>", 
        dataType: "json",
        data: {
            destination: id_kelurahan
        },
        success: function (data) { 
            data.forEach(function (item) {
                $("#layanan").append(
                    $('<option>', {
                        value: item.cost,
                        text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                    })
                );
            });
        }
});
});

$("#layanan").on('change', function() {
    ongkir = parseInt($(this).val());
    hitungTotal();
}); 
    
});
</script>
<?= $this->endSection() ?>