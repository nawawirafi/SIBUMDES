<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\DesaModel;
use App\Models\PenggunaModel;

/**
 * Controller Autentikasi Multi-Peran SIBUMDES Kabupaten Polewali Mandar.
 */
final class AuthController extends Controller
{
    public function formMasuk(): void
    {
        if (Auth::check()) {
            $this->arahkanSesuaiPeran();
        }

        $this->view('auth/masuk', [
            'judul' => 'Masuk Portal SIBUMDES',
        ]);
    }

    public function prosesMasuk(): void
    {
        $this->verifyCsrf('auth/masuk');

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $kataSandi = (string) ($_POST['kata_sandi'] ?? '');

        Session::saveOldInput(['email' => $email]);
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if ($kataSandi === '') {
            $errors['kata_sandi'] = 'Kata sandi wajib diisi.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Mohon periksa kembali email dan kata sandi Anda.');
            $this->redirect('auth/masuk');
        }

        $penggunaModel = new PenggunaModel();
        $pengguna = $penggunaModel->cariByEmail($email);

        if ($pengguna === null || !password_verify($kataSandi, (string) $pengguna['kata_sandi_hash'])) {
            Session::setErrors(['email' => 'Kombinasi email atau kata sandi tidak cocok.']);
            Session::flash('bahaya', 'Gagal masuk: email atau kata sandi salah.');
            $this->redirect('auth/masuk');
        }

        if ((int) ($pengguna['status_aktif'] ?? 0) !== 1) {
            Session::flash('bahaya', 'Akun Anda sedang dinonaktifkan oleh pengelola.');
            $this->redirect('auth/masuk');
        }

        if (
            in_array($pengguna['peran'], ['admin_bumdes', 'warga'], true) &&
            ($pengguna['status_isolasi'] ?? '') === 'nonaktif'
        ) {
            Session::flash('bahaya', 'Etalase BUMDes desa Anda sedang dinonaktifkan sementara oleh Super Admin Kabupaten.');
            $this->redirect('auth/masuk');
        }

        Session::clearOldInput();
        Auth::login($pengguna);
        Session::flash('sukses', 'Selamat datang kembali, ' . $pengguna['nama_lengkap'] . '!');
        $this->arahkanSesuaiPeran();
    }

    public function formDaftar(): void
    {
        if (Auth::check()) {
            $this->arahkanSesuaiPeran();
        }

        $desaModel = new DesaModel();
        $daftarDesaAktif = $desaModel->semuaDesa('aktif');

        $this->view('auth/daftar', [
            'judul'           => 'Daftar Akun Warga / Pembeli',
            'daftarDesaAktif' => $daftarDesaAktif,
        ]);
    }

    public function prosesDaftar(): void
    {
        $this->verifyCsrf('auth/daftar');

        $input = [
            'peran'          => trim((string) ($_POST['peran'] ?? 'pembeli')),
            'desa_id'        => trim((string) ($_POST['desa_id'] ?? '')),
            'nama_lengkap'   => trim((string) ($_POST['nama_lengkap'] ?? '')),
            'email'          => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'nomor_whatsapp' => trim((string) ($_POST['nomor_whatsapp'] ?? '')),
            'alamat_detail'  => trim((string) ($_POST['alamat_detail'] ?? '')),
        ];
        $kataSandi = (string) ($_POST['kata_sandi'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_kata_sandi'] ?? '');

        Session::saveOldInput($input);
        $errors = [];

        if (!in_array($input['peran'], ['warga', 'pembeli'], true)) {
            $errors['peran'] = 'Pilih jenis akun yang valid (Warga Petani/Peternak atau Pembeli).';
        }
        if (mb_strlen($input['nama_lengkap']) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }
        if ($input['email'] === '' || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format alamat email tidak valid.';
        }

        $digitsWa = preg_replace('/\D+/', '', $input['nomor_whatsapp']) ?? '';
        if (strlen($digitsWa) < 10 || strlen($digitsWa) > 15) {
            $errors['nomor_whatsapp'] = 'Nomor WhatsApp harus berisi 10 hingga 15 digit angka.';
        }

        $desaTerpilih = null;
        if ($input['peran'] === 'warga') {
            $desaIdInt = (int) $input['desa_id'];
            if ($desaIdInt <= 0) {
                $errors['desa_id'] = 'Warga petani/peternak wajib memilih desa BUMDes yang aktif.';
            } else {
                $desaModel = new DesaModel();
                $desaTerpilih = $desaModel->cariById($desaIdInt);
                if ($desaTerpilih === null || $desaTerpilih['status_isolasi'] !== 'aktif') {
                    $errors['desa_id'] = 'Desa yang dipilih belum aktif menerima pendaftaran warga.';
                }
            }
        }

        if (strlen($kataSandi) < 8) {
            $errors['kata_sandi'] = 'Kata sandi minimal 8 karakter.';
        } elseif ($kataSandi !== $konfirmasi) {
            $errors['konfirmasi_kata_sandi'] = 'Konfirmasi kata sandi tidak sama.';
        }

        $penggunaModel = new PenggunaModel();
        if (!isset($errors['email']) && $penggunaModel->emailSudahTerdaftar($input['email'])) {
            $errors['email'] = 'Alamat email ini sudah terdaftar. Silakan masuk.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Pendaftaran belum berhasil. Mohon perbaiki kolom yang ditandai.');
            $this->redirect('auth/daftar');
        }

        $idBaru = $penggunaModel->daftarPenggunaBaru([
            'peran'          => $input['peran'],
            'desa_id'        => $desaTerpilih !== null ? (int) $desaTerpilih['id'] : null,
            'nama_lengkap'   => $input['nama_lengkap'],
            'email'          => $input['email'],
            'nomor_whatsapp' => $input['nomor_whatsapp'],
            'kata_sandi'     => $kataSandi,
            'alamat_detail'  => $input['alamat_detail'],
        ]);

        $akunBaru = $penggunaModel->cariById($idBaru);
        Session::clearOldInput();

        if ($akunBaru !== null) {
            Auth::login($akunBaru);
        }

        Session::flash('sukses', 'Akun berhasil dibuat! Selamat bergabung di SIBUMDES Polewali Mandar.');
        $this->arahkanSesuaiPeran();
    }

    public function keluar(): void
    {
        $this->verifyCsrf('beranda');
        Auth::logout();
        Session::flash('info', 'Anda telah keluar dari sesi aplikasi dengan aman.');
        $this->redirect('auth/masuk');
    }

    private function arahkanSesuaiPeran(): never
    {
        $user = Auth::user();
        $peran = $user['peran'] ?? '';

        if ($peran === 'super_admin') {
            $this->redirect('superadmin/dashboard');
        }
        if ($peran === 'admin_bumdes') {
            if (($user['status_isolasi'] ?? '') === 'konfigurasi_awal') {
                Session::flash('peringatan', 'Lengkapi konfigurasi rekening/QRIS, WhatsApp, dan titik kumpul untuk mengaktifkan isolasi data desa Anda.');
                $this->redirect('bumdes/konfigurasi');
            }
            $this->redirect('bumdes/dashboard');
        }
        if ($peran === 'warga') {
            $this->redirect('warga/dashboard');
        }
        $this->redirect('katalog');
    }
}
