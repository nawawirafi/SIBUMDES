<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\DesaModel;
use App\Models\PenggunaModel;
use function App\Core\daftar_kecamatan_polman;

/**
 * Controller Panel Super Admin Tingkat Kabupaten Polewali Mandar (Alur 1 Flowchart).
 */
final class SuperAdminController extends Controller
{
    public function dashboard(): void
    {
        $this->requireRole(['super_admin']);

        $desaModel = new DesaModel();
        $statistik = $desaModel->statistikKabupaten();
        $daftarDesa = $desaModel->semuaDesa();

        $this->view('superadmin/dashboard', [
            'judul'      => 'Panel Super Admin Kabupaten Polewali Mandar',
            'statistik'  => $statistik,
            'daftarDesa' => $daftarDesa,
        ]);
    }

    public function formTambahDesa(): void
    {
        $this->requireRole(['super_admin']);

        $this->view('superadmin/tambah_desa', [
            'judul'           => 'Pendaftaran Desa Baru & SK BUMDes',
            'daftarKecamatan' => daftar_kecamatan_polman(),
        ]);
    }

    public function simpanDesa(): void
    {
        $this->requireRole(['super_admin']);
        $this->verifyCsrf('superadmin/desa/tambah');

        $input = [
            'nama_desa'       => trim((string) ($_POST['nama_desa'] ?? '')),
            'kecamatan'       => trim((string) ($_POST['kecamatan'] ?? '')),
            'nama_bumdes'     => trim((string) ($_POST['nama_bumdes'] ?? '')),
            'nomor_sk_bumdes' => trim((string) ($_POST['nomor_sk_bumdes'] ?? '')),
            'alamat_kantor'   => trim((string) ($_POST['alamat_kantor'] ?? '')),
            'deskripsi_desa'  => trim((string) ($_POST['deskripsi_desa'] ?? '')),
            'nama_admin'      => trim((string) ($_POST['nama_admin'] ?? '')),
            'email_admin'     => strtolower(trim((string) ($_POST['email_admin'] ?? ''))),
            'wa_admin'        => trim((string) ($_POST['wa_admin'] ?? '')),
        ];
        $kataSandiAdmin = (string) ($_POST['kata_sandi_admin'] ?? '');

        Session::saveOldInput($input);
        $errors = [];

        if (mb_strlen($input['nama_desa']) < 3) {
            $errors['nama_desa'] = 'Nama desa wajib diisi minimal 3 karakter.';
        }
        if (!in_array($input['kecamatan'], daftar_kecamatan_polman(), true)) {
            $errors['kecamatan'] = 'Pilih kecamatan resmi di wilayah Kabupaten Polewali Mandar.';
        }
        if (mb_strlen($input['nama_bumdes']) < 4) {
            $errors['nama_bumdes'] = 'Nama resmi BUMDes wajib diisi.';
        }
        if (mb_strlen($input['nomor_sk_bumdes']) < 5) {
            $errors['nomor_sk_bumdes'] = 'Nomor SK legalitas BUMDes wajib dicantumkan.';
        }
        if (mb_strlen($input['nama_admin']) < 3) {
            $errors['nama_admin'] = 'Nama pengelola Admin BUMDes wajib diisi.';
        }
        if ($input['email_admin'] === '' || !filter_var($input['email_admin'], FILTER_VALIDATE_EMAIL)) {
            $errors['email_admin'] = 'Masukkan alamat email resmi Admin BUMDes yang valid.';
        }

        $digitsWa = preg_replace('/\D+/', '', $input['wa_admin']) ?? '';
        if (strlen($digitsWa) < 10 || strlen($digitsWa) > 15) {
            $errors['wa_admin'] = 'Nomor WhatsApp Admin BUMDes harus 10–15 digit angka.';
        }
        if (strlen($kataSandiAdmin) < 8) {
            $errors['kata_sandi_admin'] = 'Kata sandi awal Admin BUMDes minimal 8 karakter.';
        }

        $penggunaModel = new PenggunaModel();
        if (!isset($errors['email_admin']) && $penggunaModel->emailSudahTerdaftar($input['email_admin'])) {
            $errors['email_admin'] = 'Email Admin BUMDes tersebut sudah terdaftar pada sistem.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Data pendaftaran desa belum lengkap. Silakan periksa kolom yang ditandai.');
            $this->redirect('superadmin/desa/tambah');
        }

        $desaModel = new DesaModel();
        $desaIdBaru = $desaModel->buatDesaDanAdmin(
            [
                'nama_desa'       => $input['nama_desa'],
                'kecamatan'       => $input['kecamatan'],
                'nama_bumdes'     => $input['nama_bumdes'],
                'nomor_sk_bumdes' => $input['nomor_sk_bumdes'],
                'alamat_kantor'   => $input['alamat_kantor'],
                'deskripsi_desa'  => $input['deskripsi_desa'],
            ],
            [
                'nama_lengkap'   => $input['nama_admin'],
                'email'          => $input['email_admin'],
                'nomor_whatsapp' => $input['wa_admin'],
                'kata_sandi'     => $kataSandiAdmin,
            ]
        );

        $desaBaru = $desaModel->cariById($desaIdBaru);
        Session::clearOldInput();
        Session::flash(
            'sukses',
            sprintf(
                'Desa "%s" berhasil didaftarkan dengan identitas desa_id #%d (%s) dan akun Admin BUMDes telah terhubung. Admin BUMDes dapat masuk untuk melengkapi konfigurasi awal.',
                $input['nama_desa'],
                $desaIdBaru,
                $desaBaru['kode_desa'] ?? ''
            )
        );
        $this->redirect('superadmin/dashboard');
    }

    public function ubahStatusDesa(): void
    {
        $this->requireRole(['super_admin']);
        $this->verifyCsrf('superadmin/dashboard');

        $desaId = (int) ($_POST['desa_id'] ?? 0);
        $statusBaru = trim((string) ($_POST['status_baru'] ?? ''));

        if ($desaId <= 0 || !in_array($statusBaru, ['aktif', 'nonaktif', 'konfigurasi_awal'], true)) {
            Session::flash('bahaya', 'Permintaan perubahan status desa tidak valid.');
            $this->redirect('superadmin/dashboard');
        }

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($desaId);
        if ($desa === null) {
            Session::flash('bahaya', 'Data desa tidak ditemukan.');
            $this->redirect('superadmin/dashboard');
        }

        $desaModel->ubahStatusIsolasi($desaId, $statusBaru);
        Session::flash('sukses', 'Status operasional ' . $desa['nama_desa'] . ' berhasil diperbarui menjadi "' . $statusBaru . '".');
        $this->redirect('superadmin/dashboard');
    }
}
