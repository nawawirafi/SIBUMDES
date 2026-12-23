<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Model Buku Kas Transparan BUMDes & Pencairan Bagi Hasil Warga (Alur 4 Flowchart).
 * Seluruh pembacaan dan pencairan terikat ketat pada desa_id sesi server.
 */
final class BukuKasModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Ringkasan buku kas transparan khusus desa_id aktif.
     *
     * @return array<string, float|int>
     */
    public function ringkasanDesa(int $sessionDesaId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) AS jumlah_catatan,
                COALESCE(SUM(total_transaksi), 0) AS total_transaksi,
                COALESCE(SUM(hak_bersih_warga), 0) AS total_hak_warga,
                COALESCE(SUM(margin_jasa_bumdes), 0) AS total_margin,
                COALESCE(SUM(CASE WHEN status_pencairan_warga = 'sudah_dicairkan' THEN hak_bersih_warga ELSE 0 END), 0) AS sudah_dicairkan_rp,
                COALESCE(SUM(CASE WHEN status_pencairan_warga = 'belum_dicairkan' THEN hak_bersih_warga ELSE 0 END), 0) AS belum_dicairkan_rp
            FROM buku_kas_bumdes
            WHERE desa_id = :session_desa_id
        ");
        $stmt->execute([':session_desa_id' => $sessionDesaId]);
        $row = $stmt->fetch() ?: [];

        return [
            'jumlah_catatan'     => (int) ($row['jumlah_catatan'] ?? 0),
            'total_transaksi'    => (float) ($row['total_transaksi'] ?? 0),
            'total_hak_warga'    => (float) ($row['total_hak_warga'] ?? 0),
            'total_margin'       => (float) ($row['total_margin'] ?? 0),
            'sudah_dicairkan_rp' => (float) ($row['sudah_dicairkan_rp'] ?? 0),
            'belum_dicairkan_rp' => (float) ($row['belum_dicairkan_rp'] ?? 0),
        ];
    }

    /**
     * Daftar catatan buku kas desa terisolasi per desa_id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarBukuKasDesa(int $sessionDesaId): array
    {
        $stmt = $this->db->prepare('
            SELECT
                k.*,
                ps.kode_pesanan,
                ps.jumlah,
                ps.nama_pembeli,
                p.nama_produk,
                p.satuan,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM buku_kas_bumdes k
            INNER JOIN pesanan ps ON ps.id = k.pesanan_id
            INNER JOIN produk p ON p.id = ps.produk_id
            INNER JOIN pengguna u ON u.id = k.warga_id
            WHERE k.desa_id = :session_desa_id
            ORDER BY k.id DESC
        ');
        $stmt->execute([':session_desa_id' => $sessionDesaId]);
        return $stmt->fetchAll();
    }

    /**
     * Pencairan hak bersih warga oleh Admin BUMDes (terkunci pada desa_id sesi).
     *
     * @return array{sukses: bool, pesan: string, kas?: array<string, mixed>}
     */
    public function tandaiPencairanWarga(int $kasId, int $sessionDesaId, int $adminId, string $catatan): array
    {
        $stmt = $this->db->prepare('
            SELECT
                k.*,
                u.nama_lengkap AS nama_warga,
                u.nomor_whatsapp AS wa_warga
            FROM buku_kas_bumdes k
            INNER JOIN pengguna u ON u.id = k.warga_id
            WHERE k.id = :id AND k.desa_id = :session_desa_id
            LIMIT 1
        ');
        $stmt->execute([
            ':id'              => $kasId,
            ':session_desa_id' => $sessionDesaId,
        ]);
        $kas = $stmt->fetch();

        if (!is_array($kas)) {
            return ['sukses' => false, 'pesan' => 'Pelanggaran isolasi dicegah: catatan kas tidak ditemukan pada desa Anda.'];
        }
        if ($kas['status_pencairan_warga'] === 'sudah_dicairkan') {
            return ['sukses' => false, 'pesan' => 'Hak warga pada transaksi ini sudah dicairkan sebelumnya.'];
        }

        $upd = $this->db->prepare("
            UPDATE buku_kas_bumdes
            SET status_pencairan_warga = 'sudah_dicairkan',
                tanggal_pencairan = CURRENT_TIMESTAMP,
                dicairkan_oleh = :admin_id,
                catatan_kas = :catatan
            WHERE id = :id AND desa_id = :session_desa_id AND status_pencairan_warga = 'belum_dicairkan'
        ");
        $upd->execute([
            ':admin_id'        => $adminId,
            ':catatan'         => $catatan,
            ':id'              => $kasId,
            ':session_desa_id' => $sessionDesaId,
        ]);

        return [
            'sukses' => true,
            'pesan'  => 'Pencairan hak warga berhasil dicatat.',
            'kas'    => $kas,
        ];
    }

    /**
     * Ringkasan hak bersih milik 1 warga pemasok.
     *
     * @return array<string, float>
     */
    public function ringkasanWarga(int $sessionWargaId, int $sessionDesaId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(hak_bersih_warga), 0) AS total_hak_bersih,
                COALESCE(SUM(CASE WHEN status_pencairan_warga = 'sudah_dicairkan' THEN hak_bersih_warga ELSE 0 END), 0) AS sudah_dicairkan,
                COALESCE(SUM(CASE WHEN status_pencairan_warga = 'belum_dicairkan' THEN hak_bersih_warga ELSE 0 END), 0) AS belum_dicairkan
            FROM buku_kas_bumdes
            WHERE warga_id = :warga_id AND desa_id = :desa_id
        ");
        $stmt->execute([
            ':warga_id' => $sessionWargaId,
            ':desa_id'  => $sessionDesaId,
        ]);
        $row = $stmt->fetch() ?: [];

        return [
            'total_hak_bersih' => (float) ($row['total_hak_bersih'] ?? 0),
            'sudah_dicairkan'  => (float) ($row['sudah_dicairkan'] ?? 0),
            'belum_dicairkan'  => (float) ($row['belum_dicairkan'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function riwayatBagiHasilWarga(int $sessionWargaId, int $sessionDesaId): array
    {
        $stmt = $this->db->prepare('
            SELECT
                k.*,
                ps.kode_pesanan,
                ps.jumlah,
                p.nama_produk
            FROM buku_kas_bumdes k
            INNER JOIN pesanan ps ON ps.id = k.pesanan_id
            INNER JOIN produk p ON p.id = ps.produk_id
            WHERE k.warga_id = :warga_id AND k.desa_id = :desa_id
            ORDER BY k.id DESC
        ');
        $stmt->execute([
            ':warga_id' => $sessionWargaId,
            ':desa_id'  => $sessionDesaId,
        ]);
        return $stmt->fetchAll();
    }
}
