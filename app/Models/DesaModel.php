<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use function App\Core\slugify;

/**
 * Model pengelolaan entitas Desa & BUMDes Multi-Tenant Kabupaten Polewali Mandar.
 */
final class DesaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Ambil daftar desa beserta statistik ringkas produk tayang dan admin pengelola.
     *
     * @return array<int, array<string, mixed>>
     */
    public function semuaDesa(?string $statusIsolasi = null, ?string $kecamatan = null): array
    {
        $sql = "
            SELECT
                d.*,
                (SELECT COUNT(*) FROM produk p WHERE p.desa_id = d.id AND p.status_kurasi = 'tayang') AS jumlah_produk_tayang,
                (SELECT COUNT(*) FROM pengguna u WHERE u.desa_id = d.id AND u.peran = 'warga') AS jumlah_warga,
                (SELECT u2.nama_lengkap FROM pengguna u2 WHERE u2.desa_id = d.id AND u2.peran = 'admin_bumdes' ORDER BY u2.id ASC LIMIT 1) AS nama_admin_bumdes,
                (SELECT u3.email FROM pengguna u3 WHERE u3.desa_id = d.id AND u3.peran = 'admin_bumdes' ORDER BY u3.id ASC LIMIT 1) AS email_admin_bumdes
            FROM desa d
            WHERE 1=1
        ";
        $params = [];

        if ($statusIsolasi !== null && $statusIsolasi !== '') {
            $sql .= ' AND d.status_isolasi = :status_isolasi';
            $params[':status_isolasi'] = $statusIsolasi;
        }
        if ($kecamatan !== null && $kecamatan !== '') {
            $sql .= ' AND d.kecamatan = :kecamatan';
            $params[':kecamatan'] = $kecamatan;
        }

        $sql .= ' ORDER BY d.status_isolasi ASC, d.kecamatan ASC, d.nama_desa ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariById(int $desaId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM desa WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $desaId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM desa WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Statistik agregat tingkat Kabupaten Polewali Mandar.
     *
     * @return array<string, int|float>
     */
    public function statistikKabupaten(): array
    {
        $totalDesa = (int) $this->db->query('SELECT COUNT(*) FROM desa')->fetchColumn();
        $desaAktif = (int) $this->db->query("SELECT COUNT(*) FROM desa WHERE status_isolasi = 'aktif'")->fetchColumn();
        $produkTayang = (int) $this->db->query("SELECT COUNT(*) FROM produk WHERE status_kurasi = 'tayang'")->fetchColumn();
        $totalWarga = (int) $this->db->query("SELECT COUNT(*) FROM pengguna WHERE peran = 'warga'")->fetchColumn();

        $kasStmt = $this->db->query('
            SELECT
                COALESCE(SUM(total_transaksi), 0) AS omzet_kabupaten,
                COALESCE(SUM(hak_bersih_warga), 0) AS total_hak_warga,
                COALESCE(SUM(margin_jasa_bumdes), 0) AS total_margin_bumdes
            FROM buku_kas_bumdes
        ');
        $kas = $kasStmt !== false ? $kasStmt->fetch() : [];

        return [
            'total_desa'          => $totalDesa,
            'desa_aktif'          => $desaAktif,
            'produk_tayang'       => $produkTayang,
            'total_warga'         => $totalWarga,
            'omzet_kabupaten'     => (float) ($kas['omzet_kabupaten'] ?? 0),
            'total_hak_warga'     => (float) ($kas['total_hak_warga'] ?? 0),
            'total_margin_bumdes' => (float) ($kas['total_margin_bumdes'] ?? 0),
        ];
    }

    /**
     * Alur 1 Flowchart: Pendaftaran Desa Baru, pembuatan otomatis kode_desa & slug,
     * serta pembuatan akun Admin BUMDes yang terikat langsung ke desa_id baru.
     *
     * @param array<string, string> $dataDesa
     * @param array<string, string> $dataAdmin
     */
    public function buatDesaDanAdmin(array $dataDesa, array $dataAdmin): int
    {
        $this->db->beginTransaction();

        try {
            $kodeKec = strtoupper(substr((string) (preg_replace('/[^a-zA-Z]/', '', $dataDesa['kecamatan']) ?? 'PLM'), 0, 3));
            if (strlen($kodeKec) < 3) {
                $kodeKec = str_pad($kodeKec, 3, 'X');
            }

            $urut = ((int) $this->db->query('SELECT COUNT(*) FROM desa')->fetchColumn()) + 1;
            $kodeDesa = sprintf('PLM-%s-%03d', $kodeKec, $urut);

            // Pastikan kode_desa unik
            $cekKode = $this->db->prepare('SELECT COUNT(*) FROM desa WHERE kode_desa = :kode');
            $cekKode->execute([':kode' => $kodeDesa]);
            if ((int) $cekKode->fetchColumn() > 0) {
                $kodeDesa .= '-' . random_int(10, 99);
            }

            $baseSlug = slugify($dataDesa['nama_desa'] . '-' . $dataDesa['kecamatan']);
            $slug = $baseSlug;
            $cekSlug = $this->db->prepare('SELECT COUNT(*) FROM desa WHERE slug = :slug');
            $cekSlug->execute([':slug' => $slug]);
            if ((int) $cekSlug->fetchColumn() > 0) {
                $slug = $baseSlug . '-' . random_int(100, 999);
            }

            $stmtDesa = $this->db->prepare("
                INSERT INTO desa (
                    kode_desa, nama_desa, kecamatan, slug, nama_bumdes, nomor_sk_bumdes,
                    deskripsi_desa, kontak_whatsapp, alamat_kantor, status_isolasi
                ) VALUES (
                    :kode_desa, :nama_desa, :kecamatan, :slug, :nama_bumdes, :nomor_sk_bumdes,
                    :deskripsi_desa, :kontak_whatsapp, :alamat_kantor, 'konfigurasi_awal'
                )
            ");
            $stmtDesa->execute([
                ':kode_desa'       => $kodeDesa,
                ':nama_desa'       => $dataDesa['nama_desa'],
                ':kecamatan'       => $dataDesa['kecamatan'],
                ':slug'            => $slug,
                ':nama_bumdes'     => $dataDesa['nama_bumdes'],
                ':nomor_sk_bumdes' => $dataDesa['nomor_sk_bumdes'],
                ':deskripsi_desa'  => $dataDesa['deskripsi_desa'] !== '' ? $dataDesa['deskripsi_desa'] : null,
                ':kontak_whatsapp' => $dataAdmin['nomor_whatsapp'],
                ':alamat_kantor'   => $dataDesa['alamat_kantor'] !== '' ? $dataDesa['alamat_kantor'] : null,
            ]);

            $desaIdBaru = (int) $this->db->lastInsertId();

            $stmtAdmin = $this->db->prepare("
                INSERT INTO pengguna (
                    desa_id, nama_lengkap, email, nomor_whatsapp, kata_sandi_hash, peran, alamat_detail, status_aktif
                ) VALUES (
                    :desa_id, :nama_lengkap, :email, :nomor_whatsapp, :kata_sandi_hash, 'admin_bumdes', :alamat_detail, 1
                )
            ");
            $stmtAdmin->execute([
                ':desa_id'         => $desaIdBaru,
                ':nama_lengkap'    => $dataAdmin['nama_lengkap'],
                ':email'           => strtolower($dataAdmin['email']),
                ':nomor_whatsapp'  => $dataAdmin['nomor_whatsapp'],
                ':kata_sandi_hash' => password_hash($dataAdmin['kata_sandi'], PASSWORD_BCRYPT),
                ':alamat_detail'   => $dataDesa['alamat_kantor'] !== '' ? $dataDesa['alamat_kantor'] : ('Kantor ' . $dataDesa['nama_bumdes']),
            ]);

            $this->db->commit();
            return $desaIdBaru;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Tahap 1.5 & 1.6 Flowchart: Konfigurasi Awal BUMDes & Aktivasi Isolasi Data desa_id.
     * Hanya memperbarui baris desa sesuai $sessionDesaId dari sesi server!
     *
     * @param array<string, mixed> $data
     */
    public function simpanKonfigurasiBumdes(int $sessionDesaId, array $data): void
    {
        $stmt = $this->db->prepare("
            UPDATE desa
            SET
                deskripsi_desa = :deskripsi_desa,
                nama_bank = :nama_bank,
                nomor_rekening = :nomor_rekening,
                atas_nama_rekening = :atas_nama_rekening,
                qris_info = :qris_info,
                kontak_whatsapp = :kontak_whatsapp,
                titik_kumpul = :titik_kumpul,
                alamat_kantor = :alamat_kantor,
                persen_dp_default = :persen_dp_default,
                status_isolasi = 'aktif'
            WHERE id = :session_desa_id
        ");

        $stmt->execute([
            ':deskripsi_desa'     => $data['deskripsi_desa'],
            ':nama_bank'          => $data['nama_bank'],
            ':nomor_rekening'     => $data['nomor_rekening'],
            ':atas_nama_rekening' => $data['atas_nama_rekening'],
            ':qris_info'          => $data['qris_info'],
            ':kontak_whatsapp'    => $data['kontak_whatsapp'],
            ':titik_kumpul'       => $data['titik_kumpul'],
            ':alamat_kantor'      => $data['alamat_kantor'],
            ':persen_dp_default'  => (int) $data['persen_dp_default'],
            ':session_desa_id'    => $sessionDesaId,
        ]);
    }

    public function ubahStatusIsolasi(int $desaId, string $statusBaru): void
    {
        if (!in_array($statusBaru, ['konfigurasi_awal', 'aktif', 'nonaktif'], true)) {
            return;
        }
        $stmt = $this->db->prepare('UPDATE desa SET status_isolasi = :status WHERE id = :id');
        $stmt->execute([
            ':status' => $statusBaru,
            ':id'     => $desaId,
        ]);
    }
}
