<?php
$statusOptions = kelompok_status_options();
$pengajianOptions = kelompok_pengajian_options();
$parent = $parent ?? [];
$children = $children ?? [];
if (!$children) {
    $children = [[]];
}
?>
<div class="card mb-4">
    <div class="card-body">
        <h4 class="h5 mb-3">Data KK dan Orang Tua</h4>
        <div class="mb-3">
            <label class="form-label">No. urut KK</label>
            <input class="form-control" value="<?php echo isset($family['nomor_urut']) ? (int)$family['nomor_urut'] : 'Dibuat otomatis setelah disimpan'; ?>" readonly>
        </div>
        <label class="form-label" for="status-kk">Status KK</label>
        <select class="form-select mb-3" id="status-kk" name="status_kk" required>
            <?php foreach ($statusOptions as $value => $label): ?>
                <option value="<?php echo kelompok_escape($value); ?>" <?php echo ($family['status'] ?? 'aktif') === $value ? 'selected' : ''; ?>><?php echo kelompok_escape($label); ?></option>
            <?php endforeach; ?>
        </select>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="nama-orang-tua">Nama orang tua/wali *</label>
                <input class="form-control" id="nama-orang-tua" name="nama_orang_tua" maxlength="150" value="<?php echo kelompok_escape($parent['nama'] ?? ''); ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="tanggal-lahir-orang-tua">Tanggal lahir orang tua</label>
                <input class="form-control" type="date" id="tanggal-lahir-orang-tua" name="tanggal_lahir_orang_tua" value="<?php echo kelompok_escape($parent['tanggal_lahir'] ?? ''); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="pekerjaan-orang-tua">Pekerjaan</label>
                <input class="form-control" id="pekerjaan-orang-tua" name="pekerjaan_orang_tua" maxlength="150" value="<?php echo kelompok_escape($parent['pekerjaan'] ?? ''); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="no-wa-orang-tua">No. WhatsApp orang tua</label>
                <input class="form-control" type="tel" id="no-wa-orang-tua" name="no_wa_orang_tua" maxlength="30" value="<?php echo kelompok_escape($parent['no_wa'] ?? ''); ?>">
            </div>
            <div class="col-md-8 mb-3">
                <label class="form-label" for="alamat-orang-tua">Alamat</label>
                <textarea class="form-control" id="alamat-orang-tua" name="alamat_orang_tua" rows="2" maxlength="1000"><?php echo kelompok_escape($parent['alamat'] ?? ''); ?></textarea>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label" for="status-orang-tua">Status orang tua</label>
                <select class="form-select" id="status-orang-tua" name="status_orang_tua" required>
                    <?php foreach ($statusOptions as $value => $label): ?>
                        <option value="<?php echo kelompok_escape($value); ?>" <?php echo ($parent['status'] ?? 'aktif') === $value ? 'selected' : ''; ?>><?php echo kelompok_escape($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h4 class="h5 mb-1">Data Anak</h4>
                <span class="text-muted">Jumlah anak dihitung otomatis dari daftar ini.</span>
            </div>
            <button class="btn btn-outline-primary" type="button" id="add-child"><i class="fas fa-plus"></i> Tambah Anak</button>
        </div>
        <div id="children-list">
            <?php foreach ($children as $child): ?>
                <div class="child-row border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <strong>Data Anak</strong>
                        <button class="btn btn-sm btn-outline-danger remove-child" type="button">Hapus dari formulir</button>
                    </div>
                    <input type="hidden" name="anak[id][]" value="<?php echo (int)($child['id'] ?? 0) ?: ''; ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama anak *</label>
                            <input class="form-control child-name" name="anak[nama][]" maxlength="150" value="<?php echo kelompok_escape($child['nama'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal lahir anak *</label>
                            <input class="form-control child-birth" type="date" name="anak[tanggal_lahir][]" value="<?php echo kelompok_escape($child['tanggal_lahir'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kelas di sekolah (PAUD–kuliah) *</label>
                            <input class="form-control child-school" name="anak[kelas_sekolah][]" maxlength="100" placeholder="Contoh: Kelas 2 SMP / Semester 1 Kuliah / Belum sekolah" value="<?php echo kelompok_escape($child['kelas_sekolah'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kelas di pengajian *</label>
                            <select class="form-select child-study" name="anak[kelas_pengajian][]">
                                <option value="">-- Pilih kelas pengajian --</option>
                                <?php foreach ($pengajianOptions as $option): ?>
                                    <option value="<?php echo kelompok_escape($option); ?>" <?php echo ($child['kelas_pengajian'] ?? '') === $option ? 'selected' : ''; ?>><?php echo kelompok_escape($option); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis kelamin *</label>
                            <select class="form-select child-gender" name="anak[jenis_kelamin][]">
                                <option value="">-- Pilih jenis kelamin --</option>
                                <?php foreach (['Laki-laki', 'Perempuan'] as $gender): ?>
                                    <option value="<?php echo kelompok_escape($gender); ?>" <?php echo ($child['jenis_kelamin'] ?? '') === $gender ? 'selected' : ''; ?>><?php echo kelompok_escape($gender); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status anak *</label>
                            <select class="form-select child-status" name="anak[status][]">
                                <?php foreach ($statusOptions as $value => $label): ?>
                                    <option value="<?php echo kelompok_escape($value); ?>" <?php echo ($child['status'] ?? 'aktif') === $value ? 'selected' : ''; ?>><?php echo kelompok_escape($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="mb-0 text-muted">Jika belum ada anak yang dicatat, hapus baris kosong sebelum menyimpan.</p>
    </div>
</div>

<template id="child-template">
    <div class="child-row border rounded p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong>Data Anak</strong>
            <button class="btn btn-sm btn-outline-danger remove-child" type="button">Hapus dari formulir</button>
        </div>
        <input type="hidden" name="anak[id][]" value="">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Nama anak *</label><input class="form-control child-name" name="anak[nama][]" maxlength="150"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Tanggal lahir anak *</label><input class="form-control child-birth" type="date" name="anak[tanggal_lahir][]"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Kelas di sekolah (PAUD–kuliah) *</label><input class="form-control child-school" name="anak[kelas_sekolah][]" maxlength="100" placeholder="Contoh: Kelas 2 SMP / Semester 1 Kuliah / Belum sekolah"></div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Kelas di pengajian *</label>
                <select class="form-select child-study" name="anak[kelas_pengajian][]">
                    <option value="">-- Pilih kelas pengajian --</option>
                    <?php foreach ($pengajianOptions as $option): ?><option value="<?php echo kelompok_escape($option); ?>"><?php echo kelompok_escape($option); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Jenis kelamin *</label>
                <select class="form-select child-gender" name="anak[jenis_kelamin][]"><option value="">-- Pilih jenis kelamin --</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Status anak *</label>
                <select class="form-select child-status" name="anak[status][]">
                    <?php foreach ($statusOptions as $value => $label): ?><option value="<?php echo kelompok_escape($value); ?>"><?php echo kelompok_escape($label); ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</template>
<script>
    const childList = document.getElementById('children-list');
    document.getElementById('add-child').addEventListener('click', () => {
        childList.appendChild(document.getElementById('child-template').content.cloneNode(true));
    });
    childList.addEventListener('click', (event) => {
        if (event.target.closest('.remove-child')) {
            event.target.closest('.child-row').remove();
        }
    });
</script>
