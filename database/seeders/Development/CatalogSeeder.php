<?php

namespace Database\Seeders\Development;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Category;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catalog built from the approved prototype titles so B9 can switch the
 * catalog source without changing what the UI shows. Draft, taken-down and
 * archived rows only exist to cover visibility states.
 */
class CatalogSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        DB::transaction(function (): void {
            $categories = $this->ensureCategories();

            foreach ($this->books() as $spec) {
                $publisher = $this->publisherBySlug($spec['publisher']);
                $book = Book::query()->where('slug', $spec['slug'])->first();

                if ($book === null) {
                    $book = Book::factory()->create([
                        'publisher_profile_id' => $publisher->id,
                        'title' => $spec['title'],
                        'slug' => $spec['slug'],
                        'author_name' => $spec['author'],
                        'description' => $spec['description'],
                        'price' => $spec['price'],
                        'discount_percent' => $spec['discount'],
                        'isbn' => $spec['isbn'],
                        'page_count' => $spec['pages'],
                        'cover_path' => $spec['cover'],
                        'preview_path' => null,
                        'file_path' => null,
                        'status' => $spec['status'],
                        'published_at' => $spec['published_days_ago'] === null
                            ? null
                            : DevelopmentData::referenceTime()->subDays($spec['published_days_ago']),
                    ]);
                } else {
                    if ($book->publisher_profile_id !== $publisher->id) {
                        $this->conflict(sprintf(
                            'Book slug [%s] belongs to publisher #%d, expected #%d. Refusing to adopt it.',
                            $spec['slug'],
                            $book->publisher_profile_id,
                            $publisher->id,
                        ));
                    }

                    if ($book->status !== $spec['status']) {
                        $this->warn(sprintf(
                            'Book [%s] already exists with status [%s] (dataset expects [%s]); preserving the developer-modified record.',
                            $spec['slug'],
                            $book->status->value,
                            $spec['status']->value,
                        ));
                    }
                }

                $this->attachCategories($book, $categories, $spec['primary'], $spec['secondary']);
            }
        });
    }

    /**
     * @return array<string, Category>
     */
    private function ensureCategories(): array
    {
        $definitions = [
            DevelopmentData::CATEGORY_SASTRA => 'Sastra & Fiksi',
            DevelopmentData::CATEGORY_PENDIDIKAN => 'Pendidikan',
            DevelopmentData::CATEGORY_BUDAYA => 'Budaya & Tradisi',
            DevelopmentData::CATEGORY_BISNIS => 'Bisnis & Ekonomi',
        ];

        $categories = [];

        foreach ($definitions as $slug => $name) {
            $categories[$slug] = Category::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );
        }

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     */
    private function attachCategories(Book $book, array $categories, string $primary, ?string $secondary): void
    {
        $pivot = [$categories[$primary]->id => ['is_primary' => true]];

        if ($secondary !== null) {
            $pivot[$categories[$secondary]->id] = ['is_primary' => false];
        }

        $book->categories()->syncWithoutDetaching($pivot);
    }

    /**
     * @return array<int, array{
     *     slug: string,
     *     title: string,
     *     author: string,
     *     publisher: string,
     *     primary: string,
     *     secondary: ?string,
     *     price: int,
     *     discount: int,
     *     isbn: string,
     *     pages: int,
     *     cover: string,
     *     status: BookStatus,
     *     published_days_ago: ?int,
     *     description: string
     * }>
     */
    private function books(): array
    {
        return [
            [
                'slug' => DevelopmentData::BOOK_LASKAR,
                'title' => 'Laskar Aksara Pasundan',
                'author' => 'Ayi R. Kurnia',
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'primary' => DevelopmentData::CATEGORY_SASTRA,
                'secondary' => DevelopmentData::CATEGORY_BUDAYA,
                'price' => 45000,
                'discount' => 0,
                'isbn' => '9786021230001',
                'pages' => 268,
                'cover' => 'covers/laskar-aksara-pasundan.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 12,
                'description' => 'Penemuan naskah daun lontar beraksara kuno mempertemukan juru pelihara naskah tua dengan generasi muda pegiat budaya. Novel ini merawat ingatan sejarah dan kearifan aksara Nusantara.',
            ],
            [
                'slug' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER,
                'title' => 'Pendidikan Karakter Sunda',
                'author' => 'Dr. Cecep Hidayat, M.Pd.',
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'primary' => DevelopmentData::CATEGORY_PENDIDIKAN,
                'secondary' => DevelopmentData::CATEGORY_BUDAYA,
                'price' => 58000,
                'discount' => 0,
                'isbn' => '9786021230002',
                'pages' => 210,
                'cover' => 'covers/B02.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 40,
                'description' => 'Buku rujukan tentang filosofi silih asah, silih asih, dan silih asuh dalam pendidikan karakter generasi muda Sunda.',
            ],
            [
                'slug' => DevelopmentData::BOOK_BUMI_PARAHYANGAN,
                'title' => 'Bumi Parahyangan: Narasi Alam',
                'author' => 'Prof. Didi Supardi',
                'publisher' => DevelopmentData::PUBLISHER_C_SLUG,
                'primary' => DevelopmentData::CATEGORY_BUDAYA,
                'secondary' => null,
                'price' => 74000,
                'discount' => 0,
                'isbn' => '9786021230003',
                'pages' => 320,
                'cover' => 'covers/B03.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 65,
                'description' => 'Uraian tentang bentang alam, tradisi, dan kehidupan masyarakat Parahyangan yang dirangkai dalam narasi kewilayahan.',
            ],
            [
                'slug' => DevelopmentData::BOOK_ANTOLOGI_PUISI,
                'title' => 'Antologi Puisi Lembayung Bandung',
                'author' => 'Dewi Sartika Putri',
                'publisher' => DevelopmentData::PUBLISHER_D_SLUG,
                'primary' => DevelopmentData::CATEGORY_SASTRA,
                'secondary' => null,
                'price' => 38000,
                'discount' => 0,
                'isbn' => '9786021230004',
                'pages' => 132,
                'cover' => 'covers/B04.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 90,
                'description' => 'Kumpulan puisi tentang senja, jalanan, dan ingatan kota Bandung yang ditulis untuk pembaca sastra daerah.',
            ],
            [
                'slug' => DevelopmentData::BOOK_JEJAK_SEJARAH,
                'title' => 'Menelusuri Jejak Sejarah Priangan',
                'author' => 'Prof. Sobana Hardjasaputra',
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'primary' => DevelopmentData::CATEGORY_BUDAYA,
                'secondary' => null,
                'price' => 52000,
                'discount' => 0,
                'isbn' => '9786021230005',
                'pages' => 286,
                'cover' => 'covers/B05.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 20,
                'description' => 'Rekonstruksi sejarah Priangan dari arsip kolonial, tradisi lisan, dan peninggalan arkeologis di Jawa Barat.',
            ],
            [
                'slug' => DevelopmentData::BOOK_WIRAUSAHA,
                'title' => 'Strategi Wirausaha Kreatif Era Digital',
                'author' => 'Rian Anggoro, M.B.A.',
                'publisher' => DevelopmentData::PUBLISHER_C_SLUG,
                'primary' => DevelopmentData::CATEGORY_BISNIS,
                'secondary' => null,
                'price' => 62000,
                'discount' => 0,
                'isbn' => '9786021230006',
                'pages' => 198,
                'cover' => 'covers/B06.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 55,
                'description' => 'Kerangka praktis membangun usaha kreatif digital, dari validasi ide hingga kanal distribusi produk.',
            ],
            [
                'slug' => DevelopmentData::BOOK_KEUANGAN_UMKM,
                'title' => 'Manajemen Keuangan UMKM Daerah',
                'author' => 'Hendra Setiawan, S.E.',
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'primary' => DevelopmentData::CATEGORY_BISNIS,
                'secondary' => null,
                'price' => 49000,
                'discount' => 0,
                'isbn' => '9786021230007',
                'pages' => 176,
                'cover' => 'covers/B07.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 33,
                'description' => 'Panduan pencatatan, penganggaran, dan pengelolaan arus kas untuk usaha mikro, kecil, dan menengah di daerah.',
            ],
            [
                'slug' => DevelopmentData::BOOK_KAMUS_SUNDA,
                'title' => 'Kamus Undak Usuk Basa Sunda',
                'author' => 'Drs. Yayat Sudaryat',
                'publisher' => DevelopmentData::PUBLISHER_D_SLUG,
                'primary' => DevelopmentData::CATEGORY_PENDIDIKAN,
                'secondary' => null,
                'price' => 48000,
                'discount' => 0,
                'isbn' => '9786021230008',
                'pages' => 340,
                'cover' => 'covers/B08.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 75,
                'description' => 'Kamus tingkatan tutur bahasa Sunda untuk pelajar, guru, dan penutur yang ingin memakai basa hormat secara tepat.',
            ],
            [
                'slug' => DevelopmentData::BOOK_EKONOMI_KERAKYATAN,
                'title' => 'Ekonomi Kerakyatan Jawa Barat',
                'author' => 'Dr. Ahmad Fauzi',
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'primary' => DevelopmentData::CATEGORY_BISNIS,
                'secondary' => DevelopmentData::CATEGORY_BUDAYA,
                'price' => 65000,
                'discount' => 0,
                'isbn' => '9786021230009',
                'pages' => 240,
                'cover' => 'covers/B09.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 110,
                'description' => 'Kajian tentang koperasi, pasar rakyat, dan model ekonomi berbasis komunitas di Jawa Barat.',
            ],
            [
                'slug' => DevelopmentData::BOOK_FILSAFAT,
                'title' => 'Filsafat Silih Asih Silih Asuh',
                'author' => 'K.H. Toto Toharudin',
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'primary' => DevelopmentData::CATEGORY_BUDAYA,
                'secondary' => null,
                'price' => 42000,
                'discount' => 0,
                'isbn' => '9786021230010',
                'pages' => 164,
                'cover' => 'covers/B10.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 15,
                'description' => 'Renungan tentang silih asih, silih asah, dan silih asuh sebagai etika hidup bersama masyarakat Sunda.',
            ],
            [
                'slug' => DevelopmentData::BOOK_METODOLOGI,
                'title' => 'Metodologi Penelitian Bahasa Daerah',
                'author' => 'Dr. Nani Darmayanti',
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'primary' => DevelopmentData::CATEGORY_PENDIDIKAN,
                'secondary' => DevelopmentData::CATEGORY_SASTRA,
                'price' => 56000,
                'discount' => 0,
                'isbn' => '9786021230011',
                'pages' => 252,
                'cover' => 'covers/B11.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 8,
                'description' => 'Metode pengumpulan dan analisis data untuk penelitian bahasa daerah, dilengkapi contoh studi di Jawa Barat.',
            ],
            [
                'slug' => DevelopmentData::BOOK_CERPEN,
                'title' => 'Kumpulan Cerpen Pasundan Kiwari',
                'author' => 'Dadan Sutisna',
                'publisher' => DevelopmentData::PUBLISHER_D_SLUG,
                'primary' => DevelopmentData::CATEGORY_SASTRA,
                'secondary' => null,
                'price' => 39000,
                'discount' => 0,
                'isbn' => '9786021230012',
                'pages' => 148,
                'cover' => 'covers/B12.jpg',
                'status' => BookStatus::Published,
                'published_days_ago' => 48,
                'description' => 'Dua belas cerpen tentang kehidupan kiwari di Pasundan, dari pasar tradisional hingga ruang digital.',
            ],
            [
                'slug' => DevelopmentData::BOOK_DRAFT_NASKAH,
                'title' => 'Naskah Sunda Kuno: Teori dan Praktik',
                'author' => 'Tim Filologi ITB',
                'publisher' => DevelopmentData::PUBLISHER_C_SLUG,
                'primary' => DevelopmentData::CATEGORY_BUDAYA,
                'secondary' => DevelopmentData::CATEGORY_PENDIDIKAN,
                'price' => 68000,
                'discount' => 0,
                'isbn' => '9786021230013',
                'pages' => 300,
                'cover' => 'covers/B13.jpg',
                'status' => BookStatus::Draft,
                'published_days_ago' => null,
                'description' => 'Draf buku ajar alih aksara dan kajian naskah Sunda kuno, belum diterbitkan ke katalog.',
            ],
            [
                'slug' => DevelopmentData::BOOK_DRAFT_PEMASARAN,
                'title' => 'Strategi Pemasaran Buku Digital',
                'author' => 'Tim UPI Press',
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'primary' => DevelopmentData::CATEGORY_BISNIS,
                'secondary' => null,
                'price' => 54000,
                'discount' => 0,
                'isbn' => '9786021230014',
                'pages' => 190,
                'cover' => 'covers/B15.jpg',
                'status' => BookStatus::Draft,
                'published_days_ago' => null,
                'description' => 'Draf panduan pemasaran e-book untuk penerbit daerah, belum diterbitkan ke katalog.',
            ],
            [
                'slug' => DevelopmentData::BOOK_TAKEN_DOWN,
                'title' => 'Panduan Literasi Digital Sekolah',
                'author' => 'Geger Sunten Editorial',
                'publisher' => DevelopmentData::PUBLISHER_D_SLUG,
                'primary' => DevelopmentData::CATEGORY_PENDIDIKAN,
                'secondary' => null,
                'price' => 46000,
                'discount' => 0,
                'isbn' => '9786021230015',
                'pages' => 160,
                'cover' => 'covers/B14.jpg',
                'status' => BookStatus::TakenDown,
                'published_days_ago' => 60,
                'description' => 'Buku panduan literasi digital yang ditarik dari katalog karena laporan isi; dipakai untuk pengujian moderasi.',
            ],
            [
                'slug' => DevelopmentData::BOOK_ARCHIVED,
                'title' => 'Cerita Rakyat Priangan untuk Anak',
                'author' => 'Kiblat Buku Utama Editorial',
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'primary' => DevelopmentData::CATEGORY_SASTRA,
                'secondary' => DevelopmentData::CATEGORY_BUDAYA,
                'price' => 35000,
                'discount' => 0,
                'isbn' => '9786021230016',
                'pages' => 96,
                'cover' => 'covers/B15.jpg',
                'status' => BookStatus::Archived,
                'published_days_ago' => 180,
                'description' => 'Kumpulan cerita rakyat Priangan untuk pembaca anak yang telah diarsipkan dari katalog aktif.',
            ],
        ];
    }
}
