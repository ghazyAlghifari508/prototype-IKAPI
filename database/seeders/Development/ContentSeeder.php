<?php

namespace Database\Seeders\Development;

use App\Enums\ContentStatus;
use App\Models\Event;
use App\Models\NewsArticle;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Agenda and news content taken from the approved prototype copy, with
 * relative dates so upcoming items stay upcoming whenever the seeder runs.
 */
class ContentSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = DevelopmentData::referenceTime();
        $admin = $this->userByEmail(DevelopmentData::ADMIN_EMAIL);

        DB::transaction(function () use ($now, $admin): void {
            foreach ($this->events() as $spec) {
                if (Event::query()->where('slug', $spec['slug'])->exists()) {
                    continue;
                }

                Event::factory()->create([
                    'title' => $spec['title'],
                    'slug' => $spec['slug'],
                    'description' => $spec['description'],
                    'body' => $spec['body'],
                    'cover_path' => $spec['cover'],
                    'starts_at' => $now->addDays($spec['starts_in_days']),
                    'ends_at' => $now->addDays($spec['starts_in_days'])->addHours($spec['duration_hours']),
                    'location' => $spec['location'],
                    'fee' => $spec['fee'],
                    'status' => $spec['status'],
                    'created_by_user_id' => $admin->id,
                    'published_at' => $spec['published_days_ago'] === null ? null : $now->subDays($spec['published_days_ago']),
                    'created_at' => $now->subDays($spec['created_days_ago']),
                    'updated_at' => $now->subDays($spec['created_days_ago']),
                ]);
            }

            foreach ($this->articles() as $spec) {
                if (NewsArticle::query()->where('slug', $spec['slug'])->exists()) {
                    continue;
                }

                NewsArticle::factory()->create([
                    'title' => $spec['title'],
                    'slug' => $spec['slug'],
                    'excerpt' => $spec['excerpt'],
                    'body' => $spec['body'],
                    'cover_path' => $spec['cover'],
                    'status' => $spec['status'],
                    'author_user_id' => $admin->id,
                    'published_at' => $spec['published_days_ago'] === null ? null : $now->subDays($spec['published_days_ago']),
                    'created_at' => $now->subDays($spec['created_days_ago']),
                    'updated_at' => $now->subDays($spec['created_days_ago']),
                ]);
            }
        });
    }

    /**
     * @return array<int, array{
     *     title: string, slug: string, description: string, body: string, cover: string,
     *     starts_in_days: int, duration_hours: int, location: string, fee: int,
     *     status: ContentStatus, published_days_ago: ?int, created_days_ago: int
     * }>
     */
    private function events(): array
    {
        return [
            [
                'title' => 'Lokakarya Filologi Populer: Mengalihaksarakan Naskah Sunda Kuno',
                'slug' => 'lokakarya-filologi-populer-naskah-sunda-kuno',
                'description' => 'Lokakarya pengantar alih aksara naskah Sunda kuno untuk pembaca umum, disertai latihan terbimbing.',
                'body' => 'Peserta dikenalkan pada bentuk aksara, kaidah penulisan, dan langkah praktis memindahkan teks dari lembar naskah ke huruf Latin. Materi disusun untuk peserta tanpa latar belakang filologi.',
                'cover' => 'events/event-community.jpg',
                'starts_in_days' => 14,
                'duration_hours' => 3,
                'location' => 'Ruang Seminar Graha IKAPI Jabar, Bandung',
                'fee' => 0,
                'status' => ContentStatus::Published,
                'published_days_ago' => 5,
                'created_days_ago' => 10,
            ],
            [
                'title' => 'Bedah Buku & Diskusi Publik: Pendidikan Karakter Berbasis Kearifan Lokal',
                'slug' => 'bedah-buku-pendidikan-karakter-kearifan-lokal',
                'description' => 'Diskusi publik bersama penulis dan praktisi pendidikan tentang pendidikan karakter berbasis kearifan lokal.',
                'body' => 'Acara membahas penggunaan nilai silih asah, silih asih, dan silih asuh dalam kurikulum sekolah dasar dan menengah di Jawa Barat.',
                'cover' => 'events/event-children-story.jpg',
                'starts_in_days' => -1,
                'duration_hours' => 3,
                'location' => 'Aula Pusat Studi Sunda, Bandung',
                'fee' => 25000,
                'status' => ContentStatus::Published,
                'published_days_ago' => 12,
                'created_days_ago' => 20,
            ],
            [
                'title' => 'Sarasehan Editor & Penulis: Standarisasi E-Book Berlisensi',
                'slug' => 'sarasehan-editor-penulis-standarisasi-ebook',
                'description' => 'Sarasehan tentang standar produksi e-book berlisensi bagi penerbit anggota IKAPI Jawa Barat.',
                'body' => 'Peserta membahas alur produksi, metadata, dan distribusi e-book berlisensi agar konsisten dengan kebutuhan pasar digital.',
                'cover' => 'events/event-webinar.jpg',
                'starts_in_days' => -30,
                'duration_hours' => 3,
                'location' => 'Daring via Zoom / Hybrid IKAPI Jabar',
                'fee' => 0,
                'status' => ContentStatus::Published,
                'published_days_ago' => 40,
                'created_days_ago' => 50,
            ],
            [
                'title' => 'Pelatihan Penerbitan Digital untuk Anggota Baru',
                'slug' => 'pelatihan-penerbitan-digital-anggota-baru',
                'description' => 'Draf agenda pelatihan alur penerbitan digital untuk anggota baru IKAPI Jawa Barat.',
                'body' => 'Materi masih dalam penyusunan. Agenda belum dipublikasikan ke halaman publik.',
                'cover' => 'events/event-book-fair.jpg',
                'starts_in_days' => 30,
                'duration_hours' => 4,
                'location' => 'Graha IKAPI Jawa Barat, Bandung',
                'fee' => 50000,
                'status' => ContentStatus::Draft,
                'published_days_ago' => null,
                'created_days_ago' => 3,
            ],
            [
                'title' => 'Festival Literasi Daerah 2026',
                'slug' => 'festival-literasi-daerah-2026',
                'description' => 'Agenda festival literasi daerah yang telah diarsipkan dari halaman agenda publik.',
                'body' => 'Festival literasi daerah yang menyatukan penerbit, komunitas, dan sekolah. Agenda telah selesai dan diarsipkan.',
                'cover' => 'events/event-book-fair.jpg',
                'starts_in_days' => -75,
                'duration_hours' => 8,
                'location' => 'Lapangan Gasibu, Bandung',
                'fee' => 0,
                'status' => ContentStatus::Archived,
                'published_days_ago' => 90,
                'created_days_ago' => 100,
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     title: string, slug: string, excerpt: string, body: string, cover: ?string,
     *     status: ContentStatus, published_days_ago: ?int, created_days_ago: int
     * }>
     */
    private function articles(): array
    {
        return [
            [
                'title' => 'Transformasi Digital Buku Klasik Sunda: Menjangkau Generasi Muda Lewat Web Reader',
                'slug' => 'transformasi-digital-buku-klasik-sunda',
                'excerpt' => 'Penerbit daerah mulai memindahkan katalog klasik ke web reader agar lebih mudah diakses generasi muda.',
                'body' => 'Digitalisasi katalog klasik membuka jalan baru bagi pembaca muda untuk mengenal karya sastra dan budaya Sunda. Penerbit menekankan pentingnya lisensi dan kualitas penyuntingan.',
                'cover' => 'events/article-digital-classic.jpg',
                'status' => ContentStatus::Published,
                'published_days_ago' => 2,
                'created_days_ago' => 3,
            ],
            [
                'title' => 'Wawancara Penulis: Merawat Ingatan Lokal Lewat Fiksi Sejarah',
                'slug' => 'wawancara-penulis-merawat-ingatan-lokal',
                'excerpt' => 'Percakapan dengan penulis tentang proses riset naskah dan tradisi lisan dalam penulisan fiksi sejarah.',
                'body' => 'Penulis menjelaskan bagaimana arsip, tradisi lisan, dan kunjungan lapangan dipadukan menjadi narasi fiksi yang tetap menghormati fakta sejarah.',
                'cover' => 'events/article-interview-author.jpg',
                'status' => ContentStatus::Published,
                'published_days_ago' => 9,
                'created_days_ago' => 10,
            ],
            [
                'title' => 'Gerakan Literasi Sekolah di Jawa Barat: Catatan Program',
                'slug' => 'gerakan-literasi-sekolah-jawa-barat',
                'excerpt' => 'Ringkasan program literasi sekolah yang melibatkan penerbit anggota IKAPI Jawa Barat.',
                'body' => 'Program literasi sekolah menggabungkan pelatihan guru, penyediaan bahan bacaan, dan kegiatan bedah buku bersama penerbit daerah.',
                'cover' => 'events/article-school-literacy.jpg',
                'status' => ContentStatus::Published,
                'published_days_ago' => 20,
                'created_days_ago' => 21,
            ],
            [
                'title' => 'Draf Laporan Tahunan Program Literasi IKAPI Jabar',
                'slug' => 'draf-laporan-tahunan-program-literasi',
                'excerpt' => 'Draf laporan tahunan yang belum dipublikasikan.',
                'body' => 'Draf ini belum dipublikasikan dan hanya tersedia untuk pengujian alur editorial.',
                'cover' => null,
                'status' => ContentStatus::Draft,
                'published_days_ago' => null,
                'created_days_ago' => 1,
            ],
        ];
    }
}
