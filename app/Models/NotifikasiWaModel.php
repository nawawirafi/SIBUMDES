<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\WhatsAppHelper;
use PDO;

/**
 * Model pencatatan jejak audit & pembuatan tautan Notifikasi WhatsApp resmi SIBUMDES.
 */
final class NotifikasiWaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function catat(
        int $desaId,
        string $tujuanPeran,
        string $namaPenerima,
        string $nomorTujuan,
        string $pesan,
        ?int $produkId = null,
        ?int $pesananId = null
    ): string {
        $waUrl = WhatsAppHelper::buildUrl($nomorTujuan, $pesan);
        $nomorBersih = WhatsAppHelper::normalizeNumber($nomorTujuan);

        if ($nomorBersih !== '') {
            $stmt = $this->db->prepare('
                INSERT INTO log_notifikasi_wa (
                    desa_id, produk_id, pesanan_id, tujuan_peran, nama_penerima, nomor_tujuan, pesan_notifikasi, tautan_wa
                ) VALUES (
                    :desa_id, :produk_id, :pesanan_id, :tujuan_peran, :nama_penerima, :nomor_tujuan, :pesan_notifikasi, :tautan_wa
                )
            ');
            $stmt->execute([
                ':desa_id'          => $desaId,
                ':produk_id'        => $produkId,
                ':pesanan_id'       => $pesananId,
                ':tujuan_peran'     => $tujuanPeran,
                ':nama_penerima'    => $namaPenerima,
                ':nomor_tujuan'     => $nomorBersih,
                ':pesan_notifikasi' => $pesan,
                ':tautan_wa'        => $waUrl,
            ]);
        }

        return $waUrl;
    }

    /**
     * Ambil riwayat notifikasi WhatsApp khusus milik desa_id aktif di sesi server.
     *
     * @return array<int, array<string, mixed>>
     */
    public function terbaruByDesa(int $sessionDesaId, int $limit = 8): array
    {
        $stmt = $this->db->prepare('
            SELECT *
            FROM log_notifikasi_wa
            WHERE desa_id = :session_desa_id
            ORDER BY id DESC
            LIMIT :batas
        ');
        $stmt->bindValue(':session_desa_id', $sessionDesaId, PDO::PARAM_INT);
        $stmt->bindValue(':batas', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
