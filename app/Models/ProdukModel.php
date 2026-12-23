<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use function App\Core\slugify;

/**
 * Model Produk Hasil Tani & Ternak Warga beserta Kurasi Kualitas BUMDes (Alur 2 Flowchart).
 */
final class ProdukModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Katalog publik Polewali Mandar & Etalase Desa (HANYA produk berstatus 'tayang' dari desa 'aktif').
     *
     * @param array<string, mixed> $filter
     * @return array<int, array<string, mixed>>
     */
    public function katalogTayang(array $filter = [], ?int $limit = null): array
    {
        $sql = "
            SELECT
                p.*,
                d.nama_desa,
                d.kecamatan,
                d.slug AS slug_desa,
                d.nama_bumdes,
                d.titik_kumpul,
                d.persen_dp_default,
                u.nama_lengkap AS nama_warga
            FROM produk p
            INNER JOIN desa d ON d.id = p.desa_id
            INNER JOIN pengguna u ON u.id = p.warga_id
            WHERE p.status_kurasi = 'tayang'
              AND d.status_isolasi = 'aktif'
        ";
        $params = [];

        if (!empty($filter['desa_id'])) {
            $sql .= ' AND p.desa_id = :desa_id';
            $params[':desa_id'] = (int) $filter['desa_id'];
        }
        if (!empty($filter['kecamatan'])) {
            $sql .= ' AND d.kecamatan = :kecamatan';
            $params[':kecamatan'] = (string) $filter['kecamatan'];
        }
        if (!empty($filter['kategori']) && in_array($filter['kategori'], ['tani', 'ternak'], true)) {
            $sql .= ' AND p.kategori = :kategori';
            $params[':kategori'] = (string) $filter['kategori'];
        }
        if (!empty($filter['satuan'])) {
            $sql .= ' AND p.satuan = :satuan';
            $params[':satuan'] = (string) $filter['satuan'];
        }
        if (!empty($filter['jenis_penawaran']) && in_array($filter['jenis_penawaran'], ['stok_siap', 'pre_order'], true)) {
            $sql .= ' AND p.jenis_penawaran = :jenis_penawaran';
            $params[':jenis_penawaran'] = (string) $filter['jenis_penawaran'];
        }
        if (!empty($filter['q'])) {
            $q = '%' . trim((string) $filter['q']) . '%';
            $sql .= ' AND (p.nama_produk LIKE :q1 OR p.deskripsi LIKE :q2 OR d.nama_desa LIKE :q3)';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
        }

        $sql .= ' ORDER BY p.stok_tersedia DESC, p.id DESC';

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Detail 1 produk tayang untuk halaman detail & checkout pembeli.
     *
     * @return array<string, mixed>|null
     */
    public function cariTayangDetail(int $id = 0, string $slug = ''): ?array
    {
        $sql = "
            SELECT
                p.*,
                d.kode_desa,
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
                d.persen_dp_default,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM produk p
            INNER JOIN desa d ON d.id = p.desa_id
            INNER JOIN pengguna u ON u.id = p.warga_id
            WHERE p.status_kurasi = 'tayang'
              AND d.status_isolasi = 'aktif'
        ";

        if ($slug !== '') {
            $sql .= ' AND p.slug_produk = :kunci LIMIT 1';
            $param = [':kunci' => $slug];
        } else {
            $sql .= ' AND p.id = :kunci LIMIT 1';
            $param = [':kunci' => $id];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Daftar produk milik warga aktif dalam desa_id sesinya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function produkMilikWarga(int $sessionWargaId, int $sessionDesaId): array
    {
        $stmt = $this->db->prepare('
            SELECT *
            FROM produk
            WHERE warga_id = :warga_id AND desa_id = :desa_id
            ORDER BY id DESC
        ');
        $stmt->execute([
            ':warga_id' => $sessionWargaId,
            ':desa_id'  => $sessionDesaId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariMilikWarga(int $produkId, int $sessionWargaId, int $sessionDesaId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT *
            FROM produk
            WHERE id = :id AND warga_id = :warga_id AND desa_id = :desa_id
            LIMIT 1
        ');
        $stmt->execute([
            ':id'       => $produkId,
            ':warga_id' => $sessionWargaId,
            ':desa_id'  => $sessionDesaId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Tahap 2.1 – 2.3 Flowchart: Simpan pengajuan produk warga berstatus 'menunggu_verifikasi'.
     *
     * @param array<string, mixed> $data
     */
    public function buatProdukWarga(int $sessionDesaId, int $sessionWargaId, array $data): int
    {
        $urut = ((int) $this->db->query('SELECT COUNT(*) FROM produk')->fetchColumn()) + 1;
        $kodeProduk = sprintf('PRD-D%02d-%04d', $sessionDesaId, $urut);

        $cekKode = $this->db->prepare('SELECT COUNT(*) FROM produk WHERE kode_produk = :kode');
        $cekKode->execute([':kode' => $kodeProduk]);
        if ((int) $cekKode->fetchColumn() > 0) {
            $kodeProduk .= '-' . random_int(10, 99);
        }

        $baseSlug = slugify((string) $data['nama_produk']);
        $slug = $baseSlug . '-' . strtolower(bin2hex(random_bytes(2)));

        $stmt = $this->db->prepare("
            INSERT INTO produk (
                desa_id, warga_id, kode_produk, nama_produk, slug_produk,
                jenis_penawaran, kategori, satuan, deskripsi, foto_produk,
                harga_dasar_warga, margin_bumdes, harga_tayang, stok_tersedia, stok_terkunci,
                ras_ternak, umur_ternak, jenis_kelamin_ternak, berat_ternak_kg, status_kesehatan,
                estimasi_panen, lokasi_kandang_lahan, status_kurasi
            ) VALUES (
                :desa_id, :warga_id, :kode_produk, :nama_produk, :slug_produk,
                :jenis_penawaran, :kategori, :satuan, :deskripsi, :foto_produk,
                :harga_dasar_warga, 0.00, 0.00, :stok_tersedia, 0,
                :ras_ternak, :umur_ternak, :jenis_kelamin_ternak, :berat_ternak_kg, :status_kesehatan,
                :estimasi_panen, :lokasi_kandang_lahan, 'menunggu_verifikasi'
            )
        ");

        $stmt->execute([
            ':desa_id'              => $sessionDesaId,
            ':warga_id'             => $sessionWargaId,
            ':kode_produk'          => $kodeProduk,
            ':nama_produk'          => $data['nama_produk'],
            ':slug_produk'          => $slug,
            ':jenis_penawaran'      => $data['jenis_penawaran'],
            ':kategori'             => $data['kategori'],
            ':satuan'               => $data['satuan'],
            ':deskripsi'            => $data['deskripsi'],
            ':foto_produk'          => $data['foto_produk'],
            ':harga_dasar_warga'    => (float) $data['harga_dasar_warga'],
            ':stok_tersedia'        => (int) $data['stok_tersedia'],
            ':ras_ternak'           => $data['ras_ternak'],
            ':umur_ternak'          => $data['umur_ternak'],
            ':jenis_kelamin_ternak' => $data['jenis_kelamin_ternak'],
            ':berat_ternak_kg'      => $data['berat_ternak_kg'],
            ':status_kesehatan'     => $data['status_kesehatan'],
            ':estimasi_panen'       => $data['estimasi_panen'],
            ':lokasi_kandang_lahan' => $data['lokasi_kandang_lahan'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Pengajuan ulang / perbaikan produk warga setelah catatan revisi BUMDes (kembali ke menunggu_verifikasi).
     *
     * @param array<string, mixed> $data
     */
    public function perbaruiProdukWarga(int $produkId, int $sessionDesaId, int $sessionWargaId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE produk
            SET
                nama_produk = :nama_produk,
                jenis_penawaran = :jenis_penawaran,
                kategori = :kategori,
                satuan = :satuan,
                deskripsi = :deskripsi,
                foto_produk = :foto_produk,
                harga_dasar_warga = :harga_dasar_warga,
                margin_bumdes = 0.00,
                harga_tayang = 0.00,
                stok_tersedia = :stok_tersedia,
                ras_ternak = :ras_ternak,
                umur_ternak = :umur_ternak,
                jenis_kelamin_ternak = :jenis_kelamin_ternak,
                berat_ternak_kg = :berat_ternak_kg,
                status_kesehatan = :status_kesehatan,
                estimasi_panen = :estimasi_panen,
                lokasi_kandang_lahan = :lokasi_kandang_lahan,
                status_kurasi = 'menunggu_verifikasi',
                catatan_revisi = NULL
            WHERE id = :id
              AND desa_id = :session_desa_id
              AND warga_id = :session_warga_id
              AND stok_terkunci = 0
        ");

        $stmt->execute([
            ':nama_produk'          => $data['nama_produk'],
            ':jenis_penawaran'      => $data['jenis_penawaran'],
            ':kategori'             => $data['kategori'],
            ':satuan'               => $data['satuan'],
            ':deskripsi'            => $data['deskripsi'],
            ':foto_produk'          => $data['foto_produk'],
            ':harga_dasar_warga'    => (float) $data['harga_dasar_warga'],
            ':stok_tersedia'        => (int) $data['stok_tersedia'],
            ':ras_ternak'           => $data['ras_ternak'],
            ':umur_ternak'          => $data['umur_ternak'],
            ':jenis_kelamin_ternak' => $data['jenis_kelamin_ternak'],
            ':berat_ternak_kg'      => $data['berat_ternak_kg'],
            ':status_kesehatan'     => $data['status_kesehatan'],
            ':estimasi_panen'       => $data['estimasi_panen'],
            ':lokasi_kandang_lahan' => $data['lokasi_kandang_lahan'],
            ':id'                   => $produkId,
            ':session_desa_id'      => $sessionDesaId,
            ':session_warga_id'     => $sessionWargaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Daftar kurasi produk khusus desa milik Admin BUMDes yang sedang login (Isolasi desa_id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarKurasiDesa(int $sessionDesaId, ?string $statusFilter = null): array
    {
        $sql = '
            SELECT
                p.*,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM produk p
            INNER JOIN pengguna u ON u.id = p.warga_id
            WHERE p.desa_id = :session_desa_id
        ';
        $params = [':session_desa_id' => $sessionDesaId];

        if ($statusFilter !== null && $statusFilter !== '') {
            $sql .= ' AND p.status_kurasi = :status';
            $params[':status'] = $statusFilter;
        }

        $sql .= "
            ORDER BY
                CASE p.status_kurasi
                    WHEN 'menunggu_verifikasi' THEN 1
                    WHEN 'perlu_revisi' THEN 2
                    WHEN 'tayang' THEN 3
                    ELSE 4
                END ASC,
                p.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariUntukKurasiDesa(int $produkId, int $sessionDesaId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT
                p.*,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM produk p
            INNER JOIN pengguna u ON u.id = p.warga_id
            WHERE p.id = :id AND p.desa_id = :session_desa_id
            LIMIT 1
        ');
        $stmt->execute([
            ':id'              => $produkId,
            ':session_desa_id' => $sessionDesaId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Tahap 2.5 Flowchart: Admin BUMDes menetapkan margin jasa kelola & menayangkan produk.
     */
    public function setujuiDanTetapkanMargin(int $produkId, int $sessionDesaId, int $adminId, float $marginBumdes): bool
    {
        $produk = $this->cariUntukKurasiDesa($produkId, $sessionDesaId);
        if ($produk === null) {
            return false;
        }

        $hargaDasar = (float) $produk['harga_dasar_warga'];
        $hargaTayang = $hargaDasar + $marginBumdes;

        $stmt = $this->db->prepare("
            UPDATE produk
            SET
                margin_bumdes = :margin_bumdes,
                harga_tayang = :harga_tayang,
                status_kurasi = 'tayang',
                catatan_revisi = NULL,
                diverifikasi_oleh = :admin_id,
                diverifikasi_pada = CURRENT_TIMESTAMP
            WHERE id = :id AND desa_id = :session_desa_id
        ");
        $stmt->execute([
            ':margin_bumdes'   => $marginBumdes,
            ':harga_tayang'    => $hargaTayang,
            ':admin_id'        => $adminId,
            ':id'              => $produkId,
            ':session_desa_id' => $sessionDesaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Tahap 2.4 Flowchart: Produk tidak valid -> beri catatan revisi & status 'perlu_revisi'.
     */
    public function mintaRevisiProduk(int $produkId, int $sessionDesaId, int $adminId, string $catatanRevisi): bool
    {
        $stmt = $this->db->prepare("
            UPDATE produk
            SET
                status_kurasi = 'perlu_revisi',
                catatan_revisi = :catatan_revisi,
                margin_bumdes = 0.00,
                harga_tayang = 0.00,
                diverifikasi_oleh = :admin_id,
                diverifikasi_pada = CURRENT_TIMESTAMP
            WHERE id = :id AND desa_id = :session_desa_id
        ");
        $stmt->execute([
            ':catatan_revisi'  => $catatanRevisi,
            ':admin_id'        => $adminId,
            ':id'              => $produkId,
            ':session_desa_id' => $sessionDesaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Ringkasan statistik produk khusus 1 desa_id.
     *
     * @return array<string, int>
     */
    public function statistikProdukDesa(int $sessionDesaId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN status_kurasi = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS menunggu_verifikasi,
                COALESCE(SUM(CASE WHEN status_kurasi = 'perlu_revisi' THEN 1 ELSE 0 END), 0) AS perlu_revisi,
                COALESCE(SUM(CASE WHEN status_kurasi = 'tayang' THEN 1 ELSE 0 END), 0) AS tayang,
                COALESCE(SUM(stok_terkunci), 0) AS total_stok_terkunci
            FROM produk
            WHERE desa_id = :session_desa_id
        ");
        $stmt->execute([':session_desa_id' => $sessionDesaId]);
        $row = $stmt->fetch() ?: [];

        return [
            'menunggu_verifikasi' => (int) ($row['menunggu_verifikasi'] ?? 0),
            'perlu_revisi'        => (int) ($row['perlu_revisi'] ?? 0),
            'tayang'              => (int) ($row['tayang'] ?? 0),
            'total_stok_terkunci' => (int) ($row['total_stok_terkunci'] ?? 0),
        ];
    }
}
