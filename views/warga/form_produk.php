<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\route_url;

$aksiForm = $modeEdit ? route_url('warga/produk/perbarui') : route_url('warga/produk/simpan');
$jenisPenawaranVal = Session::old('jenis_penawaran', (string) ($produk['jenis_penawaran'] ?? 'stok_siap'));
$kategoriVal = Session::old('kategori', (string) ($produk['kategori'] ?? 'tani'));
$satuanVal = Session::old('satuan', (string) ($produk['satuan'] ?? 'kg'));
$kelaminVal = Session::old('jenis_kelamin_ternak', (string) ($produk['jenis_kelamin_ternak'] ?? ''));
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Tahap 2.1 – 2.3 Flowchart • Kompresi Foto Otomatis</span>
            <h1 class="page-title"><?= e($judul) ?></h1>
            <p class="text-muted">Pengajuan otomatis dikirim ke <strong><?= e((string) ($desa['nama_bumdes'] ?? 'Admin BUMDes')) ?></strong> untuk dikurasi sebelum tayang di katalog Kabupaten Polewali Mandar.</p>
        </div>
        <a href="<?= e(route_url('warga/dashboard')) ?>" class="btn btn-outline">&larr; Panel Warga</a>
    </div>

    <?php if ($modeEdit && !empty($produk['catatan_revisi'])): ?>
        <div class="alert-box alert-danger" style="margin-bottom: 1.5rem;">
            <strong>Catatan Pemeriksaan Admin BUMDes:</strong><br>
            <?= e((string) $produk['catatan_revisi']) ?>
        </div>
    <?php endif; ?>

    <div class="card card-pad" style="max-width: 880px;">
        <form method="POST" action="<?= e($aksiForm) ?>" enctype="multipart/form-data" class="form-stack" novalidate>
            <?= Csrf::field() ?>
            <?php if ($modeEdit && isset($produk['id'])): ?>
                <input type="hidden" name="id" value="<?= e((string) $produk['id']) ?>">
            <?php endif; ?>

            <h2 class="section-subtitle">1. Jenis Penawaran, Kategori &amp; Satuan Dinamis</h2>
            <div class="form-row-3">
                <div class="form-group">
                    <label for="jenis_penawaran" class="form-label">Jenis Penawaran <span class="req">*</span></label>
                    <select
                        id="jenis_penawaran"
                        name="jenis_penawaran"
                        class="form-control <?= isset($formErrors['jenis_penawaran']) ? 'is-invalid' : '' ?>"
                    >
                        <option value="stok_siap" <?= $jenisPenawaranVal === 'stok_siap' ? 'selected' : '' ?>>Stok Siap Kirim / Panen</option>
                        <option value="pre_order" <?= $jenisPenawaranVal === 'pre_order' ? 'selected' : '' ?>>Pre-Order Panen / Siap Potong</option>
                    </select>
                    <?php if (isset($formErrors['jenis_penawaran'])): ?>
                        <div class="form-error"><?= e($formErrors['jenis_penawaran']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kategori" class="form-label">Kategori Komoditas <span class="req">*</span></label>
                    <select
                        id="kategori"
                        name="kategori"
                        class="form-control <?= isset($formErrors['kategori']) ? 'is-invalid' : '' ?>"
                    >
                        <option value="tani" <?= $kategoriVal === 'tani' ? 'selected' : '' ?>>Hasil Pertanian / Perkebunan</option>
                        <option value="ternak" <?= $kategoriVal === 'ternak' ? 'selected' : '' ?>>Hasil Peternakan</option>
                    </select>
                    <?php if (isset($formErrors['kategori'])): ?>
                        <div class="form-error"><?= e($formErrors['kategori']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="satuan" class="form-label">Satuan Penjualan <span class="req">*</span></label>
                    <select
                        id="satuan"
                        name="satuan"
                        class="form-control <?= isset($formErrors['satuan']) ? 'is-invalid' : '' ?>"
                    >
                        <?php foreach ($daftarSatuan as $kodeSat => $namaSat): ?>
                            <option value="<?= e($kodeSat) ?>" <?= $satuanVal === $kodeSat ? 'selected' : '' ?>><?= e($namaSat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($formErrors['satuan'])): ?>
                        <div class="form-error"><?= e($formErrors['satuan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="nama_produk" class="form-label">Nama Lengkap Produk / Komoditas <span class="req">*</span></label>
                <input
                    type="text"
                    id="nama_produk"
                    name="nama_produk"
                    value="<?= e(Session::old('nama_produk', $produk['nama_produk'] ?? '')) ?>"
                    class="form-control <?= isset($formErrors['nama_produk']) ? 'is-invalid' : '' ?>"
                    placeholder="Contoh: Sapi Bali Jantan Siap Kurban / Beras Pandan Wangi Wonomulyo"
                    required
                >
                <?php if (isset($formErrors['nama_produk'])): ?>
                    <div class="form-error"><?= e($formErrors['nama_produk']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="harga_dasar_warga" class="form-label">Harga Dasar Bersih Warga (Rp / Satuan) <span class="req">*</span></label>
                    <input
                        type="number"
                        id="harga_dasar_warga"
                        name="harga_dasar_warga"
                        min="1000"
                        step="500"
                        value="<?= e(Session::old('harga_dasar_warga', isset($produk['harga_dasar_warga']) ? (string) (int) $produk['harga_dasar_warga'] : '')) ?>"
                        class="form-control <?= isset($formErrors['harga_dasar_warga']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: 310000"
                        required
                    >
                    <small class="form-hint">Nominal utuh yang diterima warga. BUMDes akan menambahkan margin jasa kelola saat verifikasi.</small>
                    <?php if (isset($formErrors['harga_dasar_warga'])): ?>
                        <div class="form-error"><?= e($formErrors['harga_dasar_warga']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="stok_tersedia" class="form-label">Jumlah Stok Tersedia <span class="req">*</span></label>
                    <input
                        type="number"
                        id="stok_tersedia"
                        name="stok_tersedia"
                        min="1"
                        value="<?= e(Session::old('stok_tersedia', (string) ($produk['stok_tersedia'] ?? 1))) ?>"
                        class="form-control <?= isset($formErrors['stok_tersedia']) ? 'is-invalid' : '' ?>"
                        required
                    >
                    <small class="form-hint">Untuk 1 ekor sapi/kambing spesifik, isi stok <code>1</code> (dilindungi anti-double-booking).</small>
                    <?php if (isset($formErrors['stok_tersedia'])): ?>
                        <div class="form-error"><?= e($formErrors['stok_tersedia']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel Kondisional: Estimasi Panen (Wajib untuk Pre-Order) -->
            <div class="conditional-box" id="panel-estimasi-panen" <?= $jenisPenawaranVal === 'pre_order' ? '' : 'hidden' ?>>
                <h3 class="section-subtitle">Jadwal Pre-Order Panen</h3>
                <div class="form-group">
                    <label for="estimasi_panen" class="form-label">Estimasi Tanggal Panen / Siap Serah Terima <span class="req">*</span></label>
                    <input
                        type="date"
                        id="estimasi_panen"
                        name="estimasi_panen"
                        value="<?= e(Session::old('estimasi_panen', $produk['estimasi_panen'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['estimasi_panen']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (isset($formErrors['estimasi_panen'])): ?>
                        <div class="form-error"><?= e($formErrors['estimasi_panen']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel Kondisional: Spesifikasi Wajib Ternak -->
            <div class="conditional-box" id="panel-atribut-ternak" <?= $kategoriVal === 'ternak' ? '' : 'hidden' ?>>
                <h3 class="section-subtitle">Spesifikasi Wajib Ternak (Tahap 2.2 Flowchart)</h3>
                <div class="form-row-2">
                    <div class="form-group">
                        <label for="ras_ternak" class="form-label">Ras / Jenis Ternak <span class="req">*</span></label>
                        <input
                            type="text"
                            id="ras_ternak"
                            name="ras_ternak"
                            value="<?= e(Session::old('ras_ternak', $produk['ras_ternak'] ?? '')) ?>"
                            class="form-control <?= isset($formErrors['ras_ternak']) ? 'is-invalid' : '' ?>"
                            placeholder="Contoh: Sapi Bali / Kambing Kacang Mandar"
                        >
                        <?php if (isset($formErrors['ras_ternak'])): ?>
                            <div class="form-error"><?= e($formErrors['ras_ternak']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="umur_ternak" class="form-label">Umur Ternak <span class="req">*</span></label>
                        <input
                            type="text"
                            id="umur_ternak"
                            name="umur_ternak"
                            value="<?= e(Session::old('umur_ternak', $produk['umur_ternak'] ?? '')) ?>"
                            class="form-control <?= isset($formErrors['umur_ternak']) ? 'is-invalid' : '' ?>"
                            placeholder="Contoh: 24 Bulan"
                        >
                        <?php if (isset($formErrors['umur_ternak'])): ?>
                            <div class="form-error"><?= e($formErrors['umur_ternak']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="jenis_kelamin_ternak" class="form-label">Jenis Kelamin Ternak <span class="req">*</span></label>
                        <select
                            id="jenis_kelamin_ternak"
                            name="jenis_kelamin_ternak"
                            class="form-control <?= isset($formErrors['jenis_kelamin_ternak']) ? 'is-invalid' : '' ?>"
                        >
                            <option value="">-- Pilih Kelamin --</option>
                            <option value="jantan" <?= $kelaminVal === 'jantan' ? 'selected' : '' ?>>Jantan</option>
                            <option value="betina" <?= $kelaminVal === 'betina' ? 'selected' : '' ?>>Betina</option>
                        </select>
                        <?php if (isset($formErrors['jenis_kelamin_ternak'])): ?>
                            <div class="form-error"><?= e($formErrors['jenis_kelamin_ternak']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="berat_ternak_kg" class="form-label">Estimasi Bobot Hidup (Kg) <span class="req">*</span></label>
                        <input
                            type="number"
                            id="berat_ternak_kg"
                            name="berat_ternak_kg"
                            step="0.5"
                            min="1"
                            value="<?= e(Session::old('berat_ternak_kg', (string) ($produk['berat_ternak_kg'] ?? ''))) ?>"
                            class="form-control <?= isset($formErrors['berat_ternak_kg']) ? 'is-invalid' : '' ?>"
                            placeholder="Contoh: 285"
                        >
                        <?php if (isset($formErrors['berat_ternak_kg'])): ?>
                            <div class="form-error"><?= e($formErrors['berat_ternak_kg']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="status_kesehatan" class="form-label">Status Kesehatan &amp; Riwayat Vaksin/SKKH <span class="req">*</span></label>
                    <input
                        type="text"
                        id="status_kesehatan"
                        name="status_kesehatan"
                        value="<?= e(Session::old('status_kesehatan', $produk['status_kesehatan'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['status_kesehatan']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: Sehat aktif, bebas PMK, sudah diperiksa petugas keswan"
                    >
                    <?php if (isset($formErrors['status_kesehatan'])): ?>
                        <div class="form-error"><?= e($formErrors['status_kesehatan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <h2 class="section-subtitle">2. Lokasi Lahan/Kandang, Deskripsi &amp; Foto Produk</h2>
            <div class="form-group">
                <label for="lokasi_kandang_lahan" class="form-label">Lokasi Lahan Panen / Kandang Warga</label>
                <input
                    type="text"
                    id="lokasi_kandang_lahan"
                    name="lokasi_kandang_lahan"
                    value="<?= e(Session::old('lokasi_kandang_lahan', $produk['lokasi_kandang_lahan'] ?? '')) ?>"
                    class="form-control"
                    placeholder="Contoh: Dusun Sidodadi Blok Timur (penting bila pembeli memilih ambil di kandang)"
                >
            </div>

            <div class="form-group">
                <label for="deskripsi" class="form-label">Deskripsi Kualitas Produk <span class="req">*</span></label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                    class="form-control <?= isset($formErrors['deskripsi']) ? 'is-invalid' : '' ?>"
                    placeholder="Jelaskan kualitas hasil panen/ternak, varietas, cara pemeliharaan, atau ukuran kemasan..."
                    required
                ><?= e(Session::old('deskripsi', $produk['deskripsi'] ?? '')) ?></textarea>
                <?php if (isset($formErrors['deskripsi'])): ?>
                    <div class="form-error"><?= e($formErrors['deskripsi']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="foto_produk" class="form-label">Foto Asli Produk (Otomatis Dikompres Sistem)</label>
                <input
                    type="file"
                    id="foto_produk"
                    name="foto_produk"
                    accept="image/jpeg,image/png,image/webp"
                    class="form-control <?= isset($formErrors['foto_produk']) ? 'is-invalid' : '' ?>"
                >
                <small class="form-hint">Format JPG, PNG, atau WEBP (maks 5 MB). Sistem otomatis mengompres ukuran gambar agar hemat kuota masyarakat desa.</small>
                <?php if (isset($formErrors['foto_produk'])): ?>
                    <div class="form-error"><?= e($formErrors['foto_produk']) ?></div>
                <?php endif; ?>
                <?php if ($modeEdit && !empty($produk['foto_produk'])): ?>
                    <div style="margin-top: 0.6rem;">
                        <img src="<?= e(base_url((string) $produk['foto_produk'])) ?>" alt="Foto saat ini" class="thumb-md" loading="lazy">
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a href="<?= e(route_url('warga/dashboard')) ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <?= $modeEdit ? 'Simpan Revisi & Ajukan Verifikasi Ulang' : 'Kirim Pengajuan ke Admin BUMDes' ?>
                </button>
            </div>
        </form>
    </div>
</section>
