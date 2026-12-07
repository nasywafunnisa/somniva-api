<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Mengambil judul, deskripsi singkat, dan nama situs dari sebuah tautan.
 * Isi artikel TIDAK disalin; hanya metadata yang memang disediakan situs
 * untuk dibagikan (og:title, og:description).
 */
class ImporArtikel
{
    private const MAKS_ALIH = 3;
    private const MAKS_BYTE = 1_500_000;

    private const KATA_KUNCI = [
        'Kafein'    => ['kafein', 'kopi', 'caffeine', 'coffee', 'minuman energi'],
        'Kamar'     => ['kamar', 'kasur', 'bantal', 'bedroom', 'mattress', 'pencahayaan'],
        'Relaksasi' => ['relaks', 'relax', 'meditasi', 'meditation', 'napas', 'breathing', 'stres', 'stress', 'cemas', 'anxiety'],
    ];

    /**
     * Pengganti pencari alamat IP (dipakai saat tes).
     *
     * @var (callable(string): array<int, string>)|null
     */
    public static $resolver = null;

    /** @return array{judul: string, isi: string, kategori: string, sumber_nama: string, sumber_url: string} */
    public function ambil(string $url): array
    {
        [$html, $akhir] = $this->unduh($this->bersihkan($url));

        return $this->urai($html, $akhir);
    }

    /** Menyeragamkan tautan supaya tautan yang sama tidak masuk dua kali. */
    public function bersihkan(string $url): string
    {
        $p = parse_url(trim($url));
        if (! is_array($p) || empty($p['host'])) {
            throw new RuntimeException('Tautan tidak valid.');
        }

        $skema = strtolower($p['scheme'] ?? '');
        if (! in_array($skema, ['http', 'https'], true)) {
            throw new RuntimeException('Tautan harus diawali http:// atau https://.');
        }
        if (isset($p['user']) || isset($p['pass'])) {
            throw new RuntimeException('Tautan tidak boleh memuat nama pengguna atau sandi.');
        }

        $bawaan = $skema === 'https' ? 443 : 80;
        $port = $p['port'] ?? $bawaan;
        if (! in_array($port, [80, 443], true)) {
            throw new RuntimeException('Hanya port web standar yang diizinkan.');
        }

        $path = $p['path'] ?? '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        if ($path === '') {
            $path = '/';
        }

        // Buang parameter pelacak yang tidak mengubah isi halaman.
        $query = [];
        parse_str($p['query'] ?? '', $query);
        foreach (array_keys($query) as $k) {
            $nama = strtolower((string) $k);
            if (str_starts_with($nama, 'utm_') || in_array($nama, ['fbclid', 'gclid', 'mc_cid', 'mc_eid'], true)) {
                unset($query[$k]);
            }
        }

        return $skema.'://'.strtolower($p['host'])
            .($port === $bawaan ? '' : ':'.$port)
            .$path
            .($query ? '?'.http_build_query($query) : '');
    }

    /** @return array{0: string, 1: string} [html, tautan akhir setelah pengalihan] */
    private function unduh(string $url): array
    {
        for ($hop = 0; $hop <= self::MAKS_ALIH; $hop++) {
            $p = parse_url($url);
            $host = (string) $p['host'];
            $port = $p['port'] ?? (($p['scheme'] ?? 'https') === 'https' ? 443 : 80);
            $ip = $this->ipAman($host);

            $res = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'SomnivaAdmin/1.0 (impor tautan artikel)',
                    'Accept'     => 'text/html,application/xhtml+xml',
                ])
                ->withOptions([
                    'allow_redirects' => false,
                    // Kunci ke IP yang sudah diperiksa, supaya tidak dibelokkan lewat DNS.
                    'curl'            => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
                    'on_headers'      => function ($r) {
                        if ((int) $r->getHeaderLine('Content-Length') > self::MAKS_BYTE) {
                            throw new RuntimeException('Halaman terlalu besar.');
                        }
                    },
                ])
                ->get($url);

            $status = $res->status();
            if ($status >= 300 && $status < 400) {
                $lokasi = $res->header('Location');
                if ($lokasi === '') {
                    throw new RuntimeException('Pengalihan halaman tidak dikenali.');
                }
                $url = $this->bersihkan($this->gabung($url, $lokasi));
                continue;
            }
            if (! $res->successful()) {
                throw new RuntimeException("Halaman tidak bisa dibuka (kode {$status}).");
            }
            if (! str_contains(strtolower($res->header('Content-Type')), 'html')) {
                throw new RuntimeException('Tautan itu bukan halaman web.');
            }

            return [substr($res->body(), 0, self::MAKS_BYTE), $url];
        }

        throw new RuntimeException('Terlalu banyak pengalihan.');
    }

    private function gabung(string $dasar, string $lokasi): string
    {
        if (preg_match('#^https?://#i', $lokasi)) {
            return $lokasi;
        }
        $p = parse_url($dasar);
        $skema = (string) ($p['scheme'] ?? 'https');
        if (str_starts_with($lokasi, '//')) {
            return $skema.':'.$lokasi;
        }
        if (str_starts_with($lokasi, '/')) {
            return $skema.'://'.($p['host'] ?? '').(isset($p['port']) ? ':'.$p['port'] : '').$lokasi;
        }

        throw new RuntimeException('Pengalihan halaman tidak dikenali.');
    }

    /** Mengembalikan IP publik milik host, atau menolak kalau mengarah ke jaringan internal. */
    private function ipAman(string $host): string
    {
        $cari = self::$resolver ?? fn (string $h) => gethostbynamel($h) ?: [];
        $daftar = array_values($cari($host));
        if ($daftar === []) {
            throw new RuntimeException('Alamat situs tidak ditemukan.');
        }

        $bendera = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE;
        foreach ($daftar as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, $bendera) === false) {
                throw new RuntimeException('Alamat itu tidak boleh diakses dari sini.');
            }
        }

        return $daftar[0];
    }

    /** @return array{judul: string, isi: string, kategori: string, sumber_nama: string, sumber_url: string} */
    public function urai(string $html, string $url): array
    {
        $dom = new DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
        $xp = new DOMXPath($dom);

        $meta = function (array $kunci) use ($xp): string {
            foreach ($kunci as $k) {
                $simpul = $xp->query("//meta[@property='{$k}' or @name='{$k}']/@content")->item(0);
                $nilai = $simpul ? $this->rapikan((string) $simpul->nodeValue) : '';
                if ($nilai !== '') {
                    return $nilai;
                }
            }

            return '';
        };

        $host = (string) parse_url($url, PHP_URL_HOST);
        $situs = $meta(['og:site_name']);
        if ($situs === '') {
            $situs = (string) preg_replace('/^www\./i', '', $host);
        }

        $judul = $meta(['og:title', 'twitter:title']);
        if ($judul === '') {
            $t = $xp->query('//title')->item(0);
            $judul = $t ? $this->rapikan((string) $t->textContent) : '';
        }
        if ($judul === '') {
            throw new RuntimeException('Judul artikel tidak ditemukan di halaman itu.');
        }
        // Buang akhiran nama situs, misalnya "Judul | Nama Situs".
        $judul = preg_replace('/\s*[|\-–—:]\s*'.preg_quote($situs, '/').'\s*$/iu', '', $judul) ?? $judul;

        $ringkasan = $meta(['og:description', 'description', 'twitter:description']);

        return [
            'judul'       => mb_strimwidth($judul, 0, 150, '…'),
            'isi'         => mb_strimwidth($ringkasan, 0, 500, '…'),
            'kategori'    => $this->tebakKategori($judul.' '.$ringkasan),
            'sumber_nama' => mb_strimwidth($situs, 0, 100, ''),
            'sumber_url'  => $url,
        ];
    }

    private function rapikan(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($teks)));
    }

    private function tebakKategori(string $teks): string
    {
        $teks = mb_strtolower($teks);
        foreach (self::KATA_KUNCI as $kategori => $kata) {
            foreach ($kata as $k) {
                if (str_contains($teks, $k)) {
                    return $kategori;
                }
            }
        }

        return 'Kebiasaan';
    }
}