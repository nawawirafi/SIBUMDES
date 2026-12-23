<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kumpulan fungsi bantu global untuk keamanan XSS escaping, format mata uang,
 * perutean URL, dan kamus label domain SIBUMDES Polewali Mandar.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string|null $nominal): string
{
    $angka = is_numeric($nominal) ? (float) $nominal : 0.0;
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function base_url(string $path = ''): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return ($baseDir === '' ? '' : $baseDir) . '/';
    }
    return ($baseDir === '' ? '' : $baseDir) . '/' . $cleanPath;
}

/**
 * @param array<string, scalar|null> $params
 */
function route_url(string $route, array $params = []): string
{
    $query = array_merge(['r' => $route], $params);
    $filtered = [];
    foreach ($query as $k => $v) {
        if ($v !== null && $v !== '') {
            $filtered[$k] = $v;
        }
    }
    return base_url('index.php') . '?' . http_build_query($filtered);
}

function slugify(string $teks): string
{
    $lower = strtolower(trim($teks));
    $clean = preg_replace('/[^a-z0-9]+/', '-', $lower) ?? 'item';
    $clean = trim($clean, '-');
    return $clean !== '' ? $clean : 'item';
}

function format_tanggal(?string $tanggal, bool $denganWaktu = false): string
{
    if ($tanggal === null || trim($tanggal) === '') {
        return '-';
    }
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = (int) date('n', $ts);
    $hasil = date('d', $ts) . ' ' . ($bulan[$m] ?? '') . ' ' . date('Y', $ts);
    if ($denganWaktu) {
        $hasil .= ', ' . date('H:i', $ts) . ' WITA';
    }
    return $hasil;
}

/**
 * Daftar resmi 16 Kecamatan di Kabupaten Polewali Mandar.
 *
 * @return array<int, string>
 */
function daftar_kecamatan_polman(): array
{
    return [
        'Alu', 'Anreapi', 'Balanipa', 'Binuang',
        'Bulo', 'Campalagian', 'Limboro', 'Luyo',
        'Mapilli', 'Matakali', 'Matangnga', 'Polewali',
        'Tapango', 'Tinambung', 'Tubbi Taramanu', 'Wonomulyo',
    ];
}

/**
 * @return array<string, string>
 */
function daftar_satuan_produk(): array
{
    return [
        'kg'          => 'Kilogram (kg)',
        'ikat'        => 'Ikat Segar',
        'karung'      => 'Karung',
        'tandan'      => 'Tandan',
        'ekor'        => 'Ekor',
        'bobot_hidup' => 'Kg Bobot Hidup',
    ];
}

function label_satuan(string $satuan): string
{
    $map = [
        'kg'          => 'kg',
        'ikat'        => 'ikat',
        'karung'      => 'karung',
        'tandan'      => 'tandan',
        'ekor'        => 'ekor',
        'bobot_hidup' => 'kg bobot hidup',
    ];
    return $map[$satuan] ?? $satuan;
}

/**
 * @return array{label: string, kelas: string}
 */
function badge_status_kurasi(string $status): array
{
    return match ($status) {
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi BUMDes', 'kelas' => 'badge-warning'],
        'perlu_revisi'        => ['label' => 'Perlu Revisi Warga', 'kelas' => 'badge-danger'],
        'tayang'              => ['label' => 'Tayang di Katalog', 'kelas' => 'badge-success'],
        'arsip'               => ['label' => 'Diarsipkan', 'kelas' => 'badge-neutral'],
        default               => ['label' => ucfirst($status), 'kelas' => 'badge-neutral'],
    };
}

/**
 * @return array{label: string, kelas: string}
 */
function badge_status_pesanan(string $status): array
{
    return match ($status) {
        'menunggu_bayar'    => ['label' => 'Menunggu Pembayaran (Stok Dikunci)', 'kelas' => 'badge-warning'],
        'diproses_bumdes'   => ['label' => 'Diproses BUMDes & Warga', 'kelas' => 'badge-info'],
        'siap_serah_terima' => ['label' => 'Siap Serah Terima', 'kelas' => 'badge-info'],
        'mediasi_kendala'   => ['label' => 'Mediasi Kendala BUMDes', 'kelas' => 'badge-danger'],
        'selesai'           => ['label' => 'Selesai & Bagi Hasil Tercatat', 'kelas' => 'badge-success'],
        'dibatalkan'        => ['label' => 'Dibatalkan (Kunci Stok Dilepas)', 'kelas' => 'badge-danger'],
        default             => ['label' => ucfirst($status), 'kelas' => 'badge-neutral'],
    };
}

function label_metode_serah_terima(string $metode): string
{
    return match ($metode) {
        'ambil_titik_kumpul' => 'Ambil di Kantor / Titik Kumpul BUMDes',
        'kurir_desa'         => 'Diantar Kurir Desa / Ojek Lokal',
        'ambil_kandang'      => 'Ambil Langsung di Kandang Warga',
        default              => $metode,
    };
}

function label_metode_pembayaran(string $metode): string
{
    return match ($metode) {
        'dp_ternak_preorder' => 'DP Ternak / Pre-Order Panen',
        'qris_transfer'      => 'QRIS / Transfer Rekening Resmi BUMDes',
        'cod_lokal'          => 'COD Lokal (Bayar di Titik Kumpul / Desa)',
        default              => $metode,
    };
}
