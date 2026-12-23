<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Env;
use PDO;

/**
 * Model Pesanan dengan Penguncian Stok (Row Locking SELECT ... FOR UPDATE),
 * Skema Pembayaran Realistis, Mediasi, dan Pemisahan Dana Otomatis ke Buku Kas.
 */
final class PesananModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Tahap 3.4 Flowchart: Batalkan otomatis pesanan menunggu_bayar yang melewati batas waktu
     * dan belum mengunggah konfirmasi pembayaran, lalu lepaskan kunci stok kembali ke katalog.
     */
    public function lepaskanKunciStokKedaluwarsa(): int
    {
        $forUpdate = Database::forUpdateClause();
        $nowStr = date('Y-m-d H:i:s');

        $stmtCari = $this->db->prepare("
            SELECT id, produk_id, jumlah
            FROM pesanan
            WHERE status_pesanan = 'menunggu_bayar'
              AND bukti_pembayaran IS NULL
              AND (catatan_pembayaran IS NULL OR catatan_pembayaran = '')
              AND batas_waktu_bayar < :sekarang
        ");
        $stmtCari->execute([':sekarang' => $nowStr]);
        $kedaluwarsa = $stmtCari->fetchAll();

        if ($kedaluwarsa === []) {
            return 0;
        }

        $dilepas = 0;
        foreach ($kedaluwarsa as $row) {
            $this->db->beginTransaction();
            try {
                $cek = $this->db->prepare("
                    SELECT id, produk_id, jumlah, status_pesanan
                    FROM pesanan
                    WHERE id = :id AND status_pesanan = 'menunggu_bayar'
                " . $forUpdate);
                $cek->execute([':id' => (int) $row['id']]);
                $ps = $cek->fetch();

                if (!is_array($ps)) {
                    $this->db->rollBack();
                    continue;
                }

                $lockProd = $this->db->prepare('SELECT id, stok_terkunci FROM produk WHERE id = :pid' . $forUpdate);
                $lockProd->execute([':pid' => (int) $ps['produk_id']]);
                $prod = $lockProd->fetch();

                if (is_array($prod)) {
                    $jml = (int) $ps['jumlah'];
                    $terkunciBaru = max(0, (int) $prod['stok_terkunci'] - $jml);

                    $updProd = $this->db->prepare('
                        UPDATE produk
                        SET stok_tersedia = stok_tersedia + :jml,
                            stok_terkunci = :terkunci_baru
                        WHERE id = :pid
                    ');
                    $updProd->execute([
                        ':jml'           => $jml,
                        ':terkunci_baru' => $terkunciBaru,
                        ':pid'           => (int) $ps['produk_id'],
                    ]);
                }

                $updPesanan = $this->db->prepare("
                    UPDATE pesanan
                    SET status_pesanan = 'dibatalkan',
                        catatan_mediasi = 'Pesanan otomatis dibatalkan karena melewati batas waktu pembayaran dan kunci stok telah dilepas.'
                    WHERE id = :id AND dikunci_selesai = 0
                ");
                $updPesanan->execute([':id' => (int) $ps['id']]);

                $this->db->commit();
                $dilepas++;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
        }

        return $dilepas;
    }

    /**
     * Tahap 3.2 & 3.3 Flowchart (Titik Kontrol #3 — Anti-Double-Booking Row Locking):
     * Mengunci baris produk menggunakan SELECT ... FOR UPDATE dalam transaksi atomik.
     *
     * @param array<string, mixed> $input
     * @return array{sukses: bool, pesan?: string, pesanan_id?: int, kode_pesanan?: string, token_akses?: string}
     */
    public function buatPesananDenganRowLocking(array $input): array
    {
        $this->lepaskanKunciStokKedaluwarsa();

        $produkId = (int) $input['produk_id'];
        $jumlah = (int) $input['jumlah'];
        $metodeSerahTerima = (string) $input['metode_serah_terima'];
        $metodePembayaran = (string) $input['metode_pembayaran'];
        $forUpdate = Database::forUpdateClause();

        $this->db->beginTransaction();

        try {
            $stmtProduk = $this->db->prepare("
                SELECT
                    p.*,
                    d.status_isolasi,
                    d.persen_dp_default,
                    d.nama_desa,
                    d.nama_bumdes,
                    d.kontak_whatsapp AS wa_bumdes
                FROM produk p
                INNER JOIN desa d ON d.id = p.desa_id
                WHERE p.id = :produk_id
            " . $forUpdate);
            $stmtProduk->execute([':produk_id' => $produkId]);
            $produk = $stmtProduk->fetch();

            if (!is_array($produk) || $produk['status_kurasi'] !== 'tayang' || $produk['status_isolasi'] !== 'aktif') {
                $this->db->rollBack();
                return [
                    'sukses' => false,
                    'pesan'  => 'Produk sudah tidak tersedia atau belum tayang di katalog resmi BUMDes.',
                ];
            }

            if ($metodeSerahTerima === 'ambil_kandang' && $produk['kategori'] !== 'ternak') {
                $this->db->rollBack();
                return [
                    'sukses' => false,
                    'pesan'  => 'Metode Ambil Langsung di Kandang Warga khusus untuk komoditas kategori Ternak.',
                ];
            }

            $stokTersedia = (int) $produk['stok_tersedia'];
            if ($stokTersedia < $jumlah || $stokTersedia <= 0) {
                $this->db->rollBack();
                return [
                    'sukses' => false,
                    'pesan'  => 'Stok Habis / Sedang Dikunci Pembeli Lain! Tersisa ' . $stokTersedia . ' satuan yang dapat dipesan saat ini.',
                ];
            }

            // Kunci stok sementara secara atomik
            $stmtKunci = $this->db->prepare('
                UPDATE produk
                SET stok_tersedia = stok_tersedia - :jml_kurang,
                    stok_terkunci = stok_terkunci + :jml_kunci
                WHERE id = :produk_id AND stok_tersedia >= :jml_syarat
            ');
            $stmtKunci->execute([
                ':jml_kurang' => $jumlah,
                ':jml_kunci'  => $jumlah,
                ':produk_id'  => $produkId,
                ':jml_syarat' => $jumlah,
            ]);

            if ($stmtKunci->rowCount() === 0) {
                $this->db->rollBack();
                return [
                    'sukses' => false,
                    'pesan'  => 'Maaf, stok baru saja dikunci transaksi lain secara bersamaan (Anti-Double-Booking aktif).',
                ];
            }

            $hargaDasar = (float) $produk['harga_dasar_warga'];
            $marginSatuan = (float) $produk['margin_bumdes'];
            $hargaJual = (float) $produk['harga_tayang'];

            $totalHakWarga = $hargaDasar * $jumlah;
            $totalMarginBumdes = $marginSatuan * $jumlah;
            $totalBayar = $hargaJual * $jumlah;

            // Tahap 3.3 Flowchart: Perhitungan DP Ternak / Pre-Order & jadwal pelunasan
            $persenDp = max(10, min(80, (int) ($produk['persen_dp_default'] ?? Env::getInt('DEFAULT_DP_PERCENT', 30))));
            $nominalDp = 0.0;
            $sisaPelunasan = $totalBayar;
            $jadwalPelunasan = null;

            if ($metodePembayaran === 'dp_ternak_preorder') {
                if ($produk['kategori'] !== 'ternak' && $produk['jenis_penawaran'] !== 'pre_order') {
                    $this->db->rollBack();
                    return [
                        'sukses' => false,
                        'pesan'  => 'Skema DP hanya berlaku untuk pembelian komoditas Ternak atau Pre-Order Panen.',
                    ];
                }
                $nominalDp = round($totalBayar * ($persenDp / 100));
                $sisaPelunasan = max(0.0, $totalBayar - $nominalDp);
                if (!empty($produk['estimasi_panen']) && strtotime((string) $produk['estimasi_panen']) > time()) {
                    $jadwalPelunasan = (string) $produk['estimasi_panen'];
                } else {
                    $jadwalPelunasan = date('Y-m-d', strtotime('+7 days'));
                }
            }

            $holdMinutes = max(15, Env::getInt('ORDER_HOLD_MINUTES', 120));
            $batasWaktuBayar = date('Y-m-d H:i:s', time() + ($holdMinutes * 60));

            $kodePesanan = 'INV-PLM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $tokenAkses = bin2hex(random_bytes(16));

            $stmtInsert = $this->db->prepare("
                INSERT INTO pesanan (
                    kode_pesanan, token_akses, desa_id, produk_id, warga_id, pembeli_id,
                    nama_pembeli, whatsapp_pembeli, alamat_pembeli, jumlah,
                    harga_dasar_satuan, margin_bumdes_satuan, harga_jual_satuan,
                    total_hak_warga, total_margin_bumdes, total_bayar,
                    metode_serah_terima, metode_pembayaran,
                    nominal_dp, sisa_pelunasan, jadwal_pelunasan,
                    batas_waktu_bayar, status_pesanan, dikunci_selesai
                ) VALUES (
                    :kode_pesanan, :token_akses, :desa_id, :produk_id, :warga_id, :pembeli_id,
                    :nama_pembeli, :whatsapp_pembeli, :alamat_pembeli, :jumlah,
                    :harga_dasar_satuan, :margin_bumdes_satuan, :harga_jual_satuan,
                    :total_hak_warga, :total_margin_bumdes, :total_bayar,
                    :metode_serah_terima, :metode_pembayaran,
                    :nominal_dp, :sisa_pelunasan, :jadwal_pelunasan,
                    :batas_waktu_bayar, 'menunggu_bayar', 0
                )
            ");

            $stmtInsert->execute([
                ':kode_pesanan'         => $kodePesanan,
                ':token_akses'          => $tokenAkses,
                ':desa_id'              => (int) $produk['desa_id'],
                ':produk_id'            => $produkId,
                ':warga_id'             => (int) $produk['warga_id'],
                ':pembeli_id'           => $input['pembeli_id'],
                ':nama_pembeli'         => $input['nama_pembeli'],
                ':whatsapp_pembeli'     => $input['whatsapp_pembeli'],
                ':alamat_pembeli'       => $input['alamat_pembeli'],
                ':jumlah'               => $jumlah,
                ':harga_dasar_satuan'   => $hargaDasar,
                ':margin_bumdes_satuan' => $marginSatuan,
                ':harga_jual_satuan'    => $hargaJual,
                ':total_hak_warga'      => $totalHakWarga,
                ':total_margin_bumdes'  => $totalMarginBumdes,
                ':total_bayar'          => $totalBayar,
                ':metode_serah_terima'  => $metodeSerahTerima,
                ':metode_pembayaran'    => $metodePembayaran,
                ':nominal_dp'           => $nominalDp,
                ':sisa_pelunasan'       => $sisaPelunasan,
                ':jadwal_pelunasan'     => $jadwalPelunasan,
                ':batas_waktu_bayar'    => $batasWaktuBayar,
            ]);

            $pesananId = (int) $this->db->lastInsertId();
            $this->db->commit();

            return [
                'sukses'       => true,
                'pesanan_id'   => $pesananId,
                'kode_pesanan' => $kodePesanan,
                'token_akses'  => $tokenAkses,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return [
                'sukses' => false,
                'pesan'  => 'Terjadi kendala saat mengunci stok pesanan. Silakan coba kembali.',
            ];
        }
    }

    /**
     * Ambil detail lengkap pesanan beserta info produk, rekening BUMDes, dan pemasok warga.
     *
     * @return array<string, mixed>|null
     */
    public function cariDetailByKode(string $kodePesanan): ?array
    {
        $stmt = $this->db->prepare('
            SELECT
                ps.*,
                p.nama_produk,
                p.kode_produk,
                p.satuan,
                p.kategori,
                p.jenis_penawaran,
                p.foto_produk,
                p.lokasi_kandang_lahan,
                d.nama_desa,
                d.kecamatan,
                d.slug AS slug_desa,
                d.nama_bumdes,
                d.nama_bank,
                d.nomor_rekening,
                d.atas_nama_rekening,
                d.qris_info,
                d.kontak_whatsapp AS wa_bumdes,
                d.titik_kumpul,
                d.alamat_kantor,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM pesanan ps
            INNER JOIN produk p ON p.id = ps.produk_id
            INNER JOIN desa d ON d.id = ps.desa_id
            INNER JOIN pengguna u ON u.id = ps.warga_id
            WHERE ps.kode_pesanan = :kode
            LIMIT 1
        ');
        $stmt->execute([':kode' => trim($kodePesanan)]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariDetailByIdUntukDesa(int $pesananId, int $sessionDesaId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT
                ps.*,
                p.nama_produk,
                p.satuan,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM pesanan ps
            INNER JOIN produk p ON p.id = ps.produk_id
            INNER JOIN pengguna u ON u.id = ps.warga_id
            WHERE ps.id = :id AND ps.desa_id = :session_desa_id
            LIMIT 1
        ');
        $stmt->execute([
            ':id'              => $pesananId,
            ':session_desa_id' => $sessionDesaId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Verifikasi kepemilikan akses pembeli (melalui akun pembeli_id atau token_akses sesi/tautan).
     *
     * @param array<string, mixed> $pesanan
     */
    public function pembeliBerhakMengakses(array $pesanan, ?int $pembeliId, string $tokenAkses): bool
    {
        if ($tokenAkses !== '' && hash_equals((string) $pesanan['token_akses'], $tokenAkses)) {
            return true;
        }
        if ($pembeliId !== null && $pembeliId > 0 && (int) ($pesanan['pembeli_id'] ?? 0) === $pembeliId) {
            return true;
        }
        return false;
    }

    public function simpanKonfirmasiBayarPembeli(int $pesananId, ?string $buktiPath, string $catatan): bool
    {
        $sql = 'UPDATE pesanan SET catatan_pembayaran = :catatan';
        $params = [
            ':catatan' => $catatan,
            ':id'      => $pesananId,
        ];
        if ($buktiPath !== null && $buktiPath !== '') {
            $sql .= ', bukti_pembayaran = :bukti';
            $params[':bukti'] = $buktiPath;
        }
        $sql .= " WHERE id = :id AND status_pesanan = 'menunggu_bayar' AND dikunci_selesai = 0";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    /**
     * Tahap 3.4 Flowchart: Admin BUMDes memverifikasi pembayaran -> status 'diproses_bumdes'.
     *
     * @return array{sukses: bool, pesan: string, pesanan?: array<string, mixed>}
     */
    public function konfirmasiPembayaranBumdes(int $pesananId, int $sessionDesaId): array
    {
        $pesanan = $this->cariDetailByIdUntukDesa($pesananId, $sessionDesaId);
        if ($pesanan === null) {
            return ['sukses' => false, 'pesan' => 'Pelanggaran isolasi dicegah: pesanan tidak berada di ruang data desa Anda.'];
        }
        if ($pesanan['status_pesanan'] !== 'menunggu_bayar') {
            return ['sukses' => false, 'pesan' => 'Pesanan ini sudah diproses atau tidak dalam status Menunggu Bayar.'];
        }

        $stmt = $this->db->prepare("
            UPDATE pesanan
            SET status_pesanan = 'diproses_bumdes'
            WHERE id = :id AND desa_id = :session_desa_id AND status_pesanan = 'menunggu_bayar'
        ");
        $stmt->execute([
            ':id'              => $pesananId,
            ':session_desa_id' => $sessionDesaId,
        ]);

        return [
            'sukses'  => true,
            'pesan'   => 'Pembayaran berhasil diverifikasi.',
            'pesanan' => $pesanan,
        ];
    }

    /**
     * Tahap 3.4 Flowchart: Batalkan pesanan belum selesai & lepaskan kunci stok secara atomik.
     * Transaksi yang sudah 'selesai' (dikunci_selesai = 1) DILARANG dibatalkan/dihapus!
     *
     * @return array{sukses: bool, pesan: string}
     */
    public function batalkanDanLepasStok(int $pesananId, int $sessionDesaId, string $alasan): array
    {
        $forUpdate = Database::forUpdateClause();
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('
                SELECT *
                FROM pesanan
                WHERE id = :id AND desa_id = :session_desa_id
            ' . $forUpdate);
            $stmt->execute([
                ':id'              => $pesananId,
                ':session_desa_id' => $sessionDesaId,
            ]);
            $ps = $stmt->fetch();

            if (!is_array($ps)) {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Akses ditolak: pesanan tidak ditemukan di desa Anda.'];
            }

            if ((int) $ps['dikunci_selesai'] === 1 || $ps['status_pesanan'] === 'selesai') {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Transaksi yang sudah berstatus Selesai terkunci permanen dan tidak dapat dibatalkan.'];
            }

            if ($ps['status_pesanan'] === 'dibatalkan') {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Pesanan ini sudah berstatus dibatalkan sebelumnya.'];
            }

            $lockProd = $this->db->prepare('SELECT id, stok_terkunci FROM produk WHERE id = :pid' . $forUpdate);
            $lockProd->execute([':pid' => (int) $ps['produk_id']]);
            $prod = $lockProd->fetch();

            if (is_array($prod)) {
                $jml = (int) $ps['jumlah'];
                $terkunciBaru = max(0, (int) $prod['stok_terkunci'] - $jml);

                $updProd = $this->db->prepare('
                    UPDATE produk
                    SET stok_tersedia = stok_tersedia + :jml,
                        stok_terkunci = :terkunci_baru
                    WHERE id = :pid
                ');
                $updProd->execute([
                    ':jml'           => $jml,
                    ':terkunci_baru' => $terkunciBaru,
                    ':pid'           => (int) $ps['produk_id'],
                ]);
            }

            $upd = $this->db->prepare("
                UPDATE pesanan
                SET status_pesanan = 'dibatalkan',
                    catatan_mediasi = :alasan
                WHERE id = :id AND desa_id = :session_desa_id AND dikunci_selesai = 0
            ");
            $upd->execute([
                ':alasan'          => $alasan,
                ':id'              => $pesananId,
                ':session_desa_id' => $sessionDesaId,
            ]);

            $this->db->commit();
            return [
                'sukses' => true,
                'pesan'  => 'Pesanan ' . $ps['kode_pesanan'] . ' dibatalkan dan ' . $ps['jumlah'] . ' satuan stok yang dikunci telah dikembalikan ke katalog.',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['sukses' => false, 'pesan' => 'Gagal membatalkan pesanan dan melepas kunci stok.'];
        }
    }

    /**
     * Tahap 4.2 Flowchart: Tandai pesanan Siap Serah Terima (Titik Kumpul / Kurir Desa / Kandang).
     *
     * @return array{sukses: bool, pesan: string, pesanan?: array<string, mixed>}
     */
    public function ubahKeSiapSerahTerima(int $pesananId, int $sessionDesaId): array
    {
        $pesanan = $this->cariDetailByIdUntukDesa($pesananId, $sessionDesaId);
        if ($pesanan === null) {
            return ['sukses' => false, 'pesan' => 'Pesanan tidak ditemukan pada desa Anda.'];
        }
        if ($pesanan['status_pesanan'] !== 'diproses_bumdes') {
            return ['sukses' => false, 'pesan' => 'Hanya pesanan berstatus Diproses BUMDes yang dapat ditandai Siap Serah Terima.'];
        }

        $stmt = $this->db->prepare("
            UPDATE pesanan
            SET status_pesanan = 'siap_serah_terima'
            WHERE id = :id AND desa_id = :session_desa_id AND dikunci_selesai = 0
        ");
        $stmt->execute([
            ':id'              => $pesananId,
            ':session_desa_id' => $sessionDesaId,
        ]);

        return [
            'sukses'  => true,
            'pesan'   => 'Status diperbarui ke Siap Serah Terima.',
            'pesanan' => $pesanan,
        ];
    }

    /**
     * Tahap 4.2 (?) Flowchart: Pembeli melaporkan kendala ketidaksesuaian untuk dimediasi BUMDes.
     */
    public function laporkanKendala(int $pesananId, string $catatanKendala): bool
    {
        $stmt = $this->db->prepare("
            UPDATE pesanan
            SET status_pesanan = 'mediasi_kendala',
                catatan_kendala = :kendala
            WHERE id = :id
              AND status_pesanan IN ('diproses_bumdes', 'siap_serah_terima')
              AND dikunci_selesai = 0
        ");
        $stmt->execute([
            ':kendala' => $catatanKendala,
            ':id'      => $pesananId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Admin BUMDes menyelesaikan mediasi kendala sebelum transaksi dapat ditutup selesai.
     */
    public function catatHasilMediasi(int $pesananId, int $sessionDesaId, string $catatanMediasi): bool
    {
        $stmt = $this->db->prepare("
            UPDATE pesanan
            SET status_pesanan = 'siap_serah_terima',
                catatan_mediasi = :mediasi
            WHERE id = :id
              AND desa_id = :session_desa_id
              AND status_pesanan = 'mediasi_kendala'
              AND dikunci_selesai = 0
        ");
        $stmt->execute([
            ':mediasi'         => $catatanMediasi,
            ':id'              => $pesananId,
            ':session_desa_id' => $sessionDesaId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Tahap 4.3 – 4.5 Flowchart (Titik Kontrol #4 — Penguncian Selesai & Pemisahan Dana Otomatis):
     * 1. Kunci pesanan sebagai 'selesai' (dikunci_selesai = 1, immutable / no hard delete).
     * 2. Kurangi stok_terkunci secara final karena barang telah diterima pembeli.
     * 3. Pisahkan otomatis Hak Bersih Warga dan Margin Jasa Kelola BUMDes ke buku_kas_bumdes.
     *
     * @return array{sukses: bool, pesan: string}
     */
    public function selesaikanDanCatatBagiHasil(int $pesananId): array
    {
        $forUpdate = Database::forUpdateClause();
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('SELECT * FROM pesanan WHERE id = :id' . $forUpdate);
            $stmt->execute([':id' => $pesananId]);
            $ps = $stmt->fetch();

            if (!is_array($ps)) {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Data pesanan tidak ditemukan.'];
            }

            if ((int) $ps['dikunci_selesai'] === 1 || $ps['status_pesanan'] === 'selesai') {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Pesanan ini telah dikunci selesai sebelumnya.'];
            }

            if (!in_array($ps['status_pesanan'], ['diproses_bumdes', 'siap_serah_terima'], true)) {
                $this->db->rollBack();
                return ['sukses' => false, 'pesan' => 'Pesanan harus telah diverifikasi pembayarannya oleh BUMDes dan tidak sedang dalam sengketa mediasi sebelum dapat diselesaikan.'];
            }

            // Finalisasi pelepasan stok_terkunci (stok fisik telah berpindah ke pembeli)
            $lockProd = $this->db->prepare('SELECT id, stok_terkunci FROM produk WHERE id = :pid' . $forUpdate);
            $lockProd->execute([':pid' => (int) $ps['produk_id']]);
            $prod = $lockProd->fetch();

            if (is_array($prod)) {
                $terkunciBaru = max(0, (int) $prod['stok_terkunci'] - (int) $ps['jumlah']);
                $updProd = $this->db->prepare('UPDATE produk SET stok_terkunci = :terkunci WHERE id = :pid');
                $updProd->execute([
                    ':terkunci' => $terkunciBaru,
                    ':pid'      => (int) $ps['produk_id'],
                ]);
            }

            // Kunci transaksi permanen sebagai selesai
            $updPesanan = $this->db->prepare("
                UPDATE pesanan
                SET status_pesanan = 'selesai',
                    dikunci_selesai = 1,
                    selesai_pada = CURRENT_TIMESTAMP
                WHERE id = :id AND dikunci_selesai = 0
            ");
            $updPesanan->execute([':id' => $pesananId]);

            // Pemisahan dana otomatis ke Buku Kas Transparan BUMDes
            $nomorReferensi = sprintf('KAS-D%02d-%s-%04d', (int) $ps['desa_id'], date('Ymd'), $pesananId);
            $stmtKas = $this->db->prepare("
                INSERT INTO buku_kas_bumdes (
                    desa_id, pesanan_id, warga_id, nomor_referensi,
                    total_transaksi, hak_bersih_warga, margin_jasa_bumdes,
                    status_pencairan_warga, catatan_kas
                ) VALUES (
                    :desa_id, :pesanan_id, :warga_id, :nomor_referensi,
                    :total_transaksi, :hak_bersih_warga, :margin_jasa_bumdes,
                    'belum_dicairkan', 'Pemisahan dana otomatis transaksi selesai & terverifikasi penerima.'
                )
            ");
            $stmtKas->execute([
                ':desa_id'            => (int) $ps['desa_id'],
                ':pesanan_id'         => $pesananId,
                ':warga_id'           => (int) $ps['warga_id'],
                ':nomor_referensi'    => $nomorReferensi,
                ':total_transaksi'    => (float) $ps['total_bayar'],
                ':hak_bersih_warga'   => (float) $ps['total_hak_warga'],
                ':margin_jasa_bumdes' => (float) $ps['total_margin_bumdes'],
            ]);

            $this->db->commit();

            return [
                'sukses' => true,
                'pesan'  => 'Terima kasih! Pesanan dikunci sebagai SELESAI dan dana otomatis dipisahkan ke Buku Kas Transparan Desa (Ref: ' . $nomorReferensi . ').',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['sukses' => false, 'pesan' => 'Gagal mengunci penyelesaian transaksi dan pencatatan bagi hasil.'];
        }
    }

    /**
     * Daftar pesanan terisolasi untuk Admin BUMDes sesuai session desa_id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pesananByDesa(int $sessionDesaId, ?string $statusFilter = null): array
    {
        $sql = '
            SELECT
                ps.*,
                p.nama_produk,
                p.satuan,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM pesanan ps
            INNER JOIN produk p ON p.id = ps.produk_id
            INNER JOIN pengguna u ON u.id = ps.warga_id
            WHERE ps.desa_id = :session_desa_id
        ';
        $params = [':session_desa_id' => $sessionDesaId];

        if ($statusFilter !== null && $statusFilter !== '') {
            $sql .= ' AND ps.status_pesanan = :status';
            $params[':status'] = $statusFilter;
        }

        $sql .= ' ORDER BY ps.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Daftar pesanan khusus produk milik warga aktif dalam desa_id sesinya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pesananUntukWarga(int $sessionWargaId, int $sessionDesaId): array
    {
        $stmt = $this->db->prepare('
            SELECT
                ps.*,
                p.nama_produk,
                p.satuan
            FROM pesanan ps
            INNER JOIN produk p ON p.id = ps.produk_id
            WHERE ps.warga_id = :warga_id AND ps.desa_id = :desa_id
            ORDER BY ps.id DESC
        ');
        $stmt->execute([
            ':warga_id' => $sessionWargaId,
            ':desa_id'  => $sessionDesaId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Daftar pesanan untuk halaman Pesanan Saya (berdasarkan akun login atau daftar kode sesi).
     *
     * @param array<int, string> $kodeSesiTamu
     * @return array<int, array<string, mixed>>
     */
    public function pesananPembeli(?int $pembeliId, array $kodeSesiTamu = []): array
    {
        if (($pembeliId === null || $pembeliId <= 0) && $kodeSesiTamu === []) {
            return [];
        }

        $conditions = [];
        $params = [];

        if ($pembeliId !== null && $pembeliId > 0) {
            $conditions[] = 'ps.pembeli_id = :pembeli_id';
            $params[':pembeli_id'] = $pembeliId;
        }

        if ($kodeSesiTamu !== []) {
            $placeholders = [];
            foreach (array_values($kodeSesiTamu) as $idx => $kode) {
                $ph = ':k_' . $idx;
                $placeholders[] = $ph;
                $params[$ph] = $kode;
            }
            $conditions[] = 'ps.kode_pesanan IN (' . implode(', ', $placeholders) . ')';
        }

        $sql = '
            SELECT
                ps.*,
                p.nama_produk,
                p.satuan,
                d.nama_desa,
                d.nama_bumdes
            FROM pesanan ps
            INNER JOIN produk p ON p.id = ps.produk_id
            INNER JOIN desa d ON d.id = ps.desa_id
            WHERE (' . implode(' OR ', $conditions) . ')
            ORDER BY ps.id DESC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Statistik pesanan terisolasi per desa_id.
     *
     * @return array<string, int>
     */
    public function statistikPesananDesa(int $sessionDesaId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN status_pesanan = 'menunggu_bayar' THEN 1 ELSE 0 END), 0) AS menunggu_bayar,
                COALESCE(SUM(CASE WHEN status_pesanan IN ('diproses_bumdes', 'siap_serah_terima') THEN 1 ELSE 0 END), 0) AS diproses_bumdes,
                COALESCE(SUM(CASE WHEN status_pesanan = 'mediasi_kendala' THEN 1 ELSE 0 END), 0) AS mediasi_kendala,
                COALESCE(SUM(CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai
            FROM pesanan
            WHERE desa_id = :session_desa_id
        ");
        $stmt->execute([':session_desa_id' => $sessionDesaId]);
        $row = $stmt->fetch() ?: [];

        return [
            'menunggu_bayar'  => (int) ($row['menunggu_bayar'] ?? 0),
            'diproses_bumdes' => (int) ($row['diproses_bumdes'] ?? 0),
            'mediasi_kendala' => (int) ($row['mediasi_kendala'] ?? 0),
            'selesai'         => (int) ($row['selesai'] ?? 0),
        ];
    }
}
