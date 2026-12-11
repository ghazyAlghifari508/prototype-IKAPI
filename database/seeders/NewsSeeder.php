<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\NewsArticle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;

/**
 * Five starter news/blog posts for the public news section and the administrator "Kelola Berita" screen.
 *
 * Explicit invocation only: `php artisan db:seed --class=NewsSeeder`. Guarded like every development
 * seeder and idempotent by slug, so rerunning never duplicates an article or resets admin edits to the body.
 */
class NewsSeeder extends Seeder
{
    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $authorId = User::query()->where('role', 'admin')->orderBy('id')->value('id');
        $publishedFrom = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->subDays(24);

        foreach ($this->articles() as $index => $article) {
            NewsArticle::query()->firstOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'excerpt' => $article['excerpt'],
                    'body' => $article['body'],
                    'cover_path' => null,
                    'status' => ContentStatus::Published,
                    'author_user_id' => $authorId,
                    'published_at' => $publishedFrom->addDays($index * 6)->setTime(9, 30),
                ],
            );
        }

        $this->command?->info('News dataset is ready.');
    }

    /**
     * @return array<int, array{slug: string, title: string, excerpt: string, body: string}>
     */
    private function articles(): array
    {
        return [
            [
                'slug' => 'digitalisasi-naskah-sunda-klasik',
                'title' => 'Digitalisasi Naskah Sunda Klasik Menjangkau Pembaca Muda',
                'excerpt' => 'IKAPI Jawa Barat bersama jejaring penerbit daerah mempercepat alih wahana naskah klasik ke format digital yang ramah peramban.',
                'body' => "Alih wahana naskah Sunda klasik ke format digital memasuki tahap baru. Sejumlah penerbit anggota menyiapkan master berkas beresolusi tinggi agar teks lontar dan daluwang tetap terbaca tanpa merusak fisik naskah.\n\nKetua IKAPI Jawa Barat menegaskan bahwa digitalisasi bukan sekadar memindai halaman, melainkan kerja penyuntingan: transliterasi, penyeragaman ejaan, dan penambahan catatan kaki agar konteks sejarahnya tidak hilang.\n\n\"Yang kami kejar bukan arsip yang tersimpan rapi, tetapi naskah yang benar-benar dibaca generasi muda,\" ujarnya saat membuka lokakarya penyuntingan naskah di Bandung.",
            ],
            [
                'slug' => 'penerbit-daerah-dan-pasar-digital',
                'title' => 'Penerbit Daerah Mulai Menemukan Ritme di Pasar Digital',
                'excerpt' => 'Laporan penjualan kuartal ini menunjukkan kenaikan judul daerah yang terjual melalui kanal daring IKAPI Store.',
                'body' => "Penerbit daerah yang selama ini bergantung pada bazar dan toko fisik mulai menemukan ritme baru di kanal digital. Data penjualan IKAPI Store menunjukkan judul bertema sejarah lokal dan sastra Sunda menjadi penyumbang terbesar.\n\nMenurut pengelola kanal, faktor penentunya bukan diskon, melainkan kelengkapan metadata: sinopsis yang jujur, halaman contoh yang bisa dibaca, dan penanda kategori yang tepat.\n\nPenerbit diminta menjaga kualitas berkas. Berkas yang berat dan tidak dioptimalkan membuat pembaca berhenti di halaman pertama.",
            ],
            [
                'slug' => 'lokakarya-penulisan-untuk-guru',
                'title' => 'Lokakarya Penulisan Bahan Ajar untuk Guru Bahasa Sunda',
                'excerpt' => 'Dua puluh lima guru mengikuti pelatihan menyusun bahan ajar yang layak terbit dan sesuai kurikulum daerah.',
                'body' => "Sebanyak dua puluh lima guru bahasa Sunda mengikuti lokakarya penyusunan bahan ajar di Bandung. Materi mencakup riset sederhana, struktur bab, penyuntingan, dan etika kutipan.\n\nPeserta diminta menulis satu modul utuh selama tiga hari. Hasilnya dinilai oleh penyunting dari tiga penerbit anggota, dengan catatan yang bisa langsung dipakai untuk revisi.\n\nProgram ini akan berlanjut dengan pendampingan daring selama satu semester sebelum naskah terbaik diajukan ke dewan redaksi penerbit.",
            ],
            [
                'slug' => 'literasi-anak-dan-cerita-rakyat',
                'title' => 'Cerita Rakyat Priangan Kembali Dicetak untuk Pembaca Anak',
                'excerpt' => 'Seri cerita rakyat Priangan diterbitkan ulang dengan ilustrasi baru dan bahasa yang lebih ramah anak.',
                'body' => "Seri cerita rakyat Priangan diterbitkan ulang dengan ilustrasi baru. Penyuntingan bahasa dilakukan agar kalimat panjang peninggalan terbitan lama lebih mudah diikuti pembaca usia sekolah dasar.\n\nTim penyunting mempertahankan alur asli cerita, termasuk nama tempat dan tokoh, supaya nilai kesejarahannya tetap utuh.\n\nEdisi baru ini menyertakan lembar aktivitas untuk guru dan orang tua, berisi pertanyaan pemantik serta catatan latar budaya tiap cerita.",
            ],
            [
                'slug' => 'perpustakaan-desa-dan-kolaborasi-penerbit',
                'title' => 'Kolaborasi Penerbit dan Perpustakaan Desa di Jawa Barat',
                'excerpt' => 'Skema titip baca dan paket buku bergilir diperluas ke lima kabupaten tahun ini.',
                'body' => "Skema titip baca antara penerbit anggota dan perpustakaan desa diperluas ke lima kabupaten. Paket buku bergilir dikirim setiap dua bulan dan dicatat dalam daftar pinjaman bersama.\n\nPenerbit menilai skema ini membantu mengukur judul yang benar-benar dibaca masyarakat, bukan hanya judul yang laku di kota.\n\nPada tahap berikutnya, perpustakaan desa akan mendapat pendampingan katalogisasi daring agar koleksinya mudah dicari pembaca di kabupaten lain.",
            ],
        ];
    }
}
