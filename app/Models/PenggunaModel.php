<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Model autentikasi dan manajemen pengguna multi-peran SIBUMDES Polewali Mandar.
 */
final class PenggunaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('
            SELECT
                u.*,
                d.nama_desa,
                d.nama_bumdes,
                d.slug AS slug_desa,
                d.status_isolasi
            FROM pengguna u
            LEFT JOIN desa d ON d.id = u.desa_id
            WHERE u.email = :email
            LIMIT 1
        ');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT
                u.*,
                d.nama_desa,
                d.nama_bumdes,
                d.slug AS slug_desa,
                d.status_isolasi
            FROM pengguna u
            LEFT JOIN desa d ON d.id = u.desa_id
            WHERE u.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function emailSudahTerdaftar(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pengguna WHERE email = :email');
        $stmt->execute([':email' => strtolower(trim($email))]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Pendaftaran akun mandiri untuk peran Warga (Petani/Peternak) atau Pembeli.
     *
     * @param array<string, mixed> $data
     */
    public function daftarPenggunaBaru(array $data): int
    {
        $peran = in_array($data['peran'], ['warga', 'pembeli'], true) ? (string) $data['peran'] : 'pembeli';
        $desaId = ($peran === 'warga' && !empty($data['desa_id'])) ? (int) $data['desa_id'] : null;

        $stmt = $this->db->prepare('
            INSERT INTO pengguna (
                desa_id, nama_lengkap, email, nomor_whatsapp, kata_sandi_hash, peran, alamat_detail, status_aktif
            ) VALUES (
                :desa_id, :nama_lengkap, :email, :nomor_whatsapp, :kata_sandi_hash, :peran, :alamat_detail, 1
            )
        ');
        $stmt->execute([
            ':desa_id'         => $desaId,
            ':nama_lengkap'    => $data['nama_lengkap'],
            ':email'           => strtolower(trim((string) $data['email'])),
            ':nomor_whatsapp'  => $data['nomor_whatsapp'],
            ':kata_sandi_hash' => password_hash((string) $data['kata_sandi'], PASSWORD_BCRYPT),
            ':peran'           => $peran,
            ':alamat_detail'   => $data['alamat_detail'] !== '' ? $data['alamat_detail'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Ambil kontak Admin BUMDes untuk pengiriman notifikasi WhatsApp otomatis desa terkait.
     *
     * @return array<string, mixed>|null
     */
    public function adminUtamaDesa(int $desaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, nama_lengkap, nomor_whatsapp, email
            FROM pengguna
            WHERE desa_id = :desa_id AND peran = 'admin_bumdes' AND status_aktif = 1
            ORDER BY id ASC
            LIMIT 1
        ");
        $stmt->execute([':desa_id' => $desaId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }
}
