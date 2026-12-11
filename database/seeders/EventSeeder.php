<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Canonical public agenda events. Replaces rows with the same titles seeded by older
 * development datasets so the public listing never shows duplicates.
 *
 * php artisan db:seed --class=EventSeeder
 */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::query()->where('role', UserRole::Admin)->value('id');

        $events = [
            [
                'title' => 'Lokakarya Filologi Populer: Mengalihaksarakan Naskah Sunda Kuno',
                'starts_at' => '2026-11-18 10:00:00',
                'ends_at' => '2026-11-18 12:30:00',
                'location' => 'Ruang Seminar Graha IKAPI Jabar, Bandung',
                'fee' => 0,
                'cover_path' => 'events/event-community.jpg',
                'description' => 'Lokakarya ini membuka cara membaca dan mengalihaksarakan naskah Sunda kuno bagi pembaca umum. Peserta dikenalkan pada bentuk aksara, kaidah penulisan, serta langkah praktis memindahkan teks dari lembar naskah ke huruf Latin.',
                'body' => 'Lokakarya ini membuka cara membaca dan mengalihaksarakan naskah Sunda kuno bagi pembaca umum. Peserta dikenalkan pada bentuk aksara, kaidah penulisan, serta langkah praktis memindahkan teks dari lembar naskah ke huruf Latin.

Materi disusun untuk peserta tanpa latar belakang filologi. Setiap sesi disertai latihan terbimbing menggunakan lembar kerja yang disediakan panitia.',
                'details' => [
                    'category' => 'Lokakarya',
                    'format' => 'Tatap muka',
                    'organizer' => 'Kiblat Buku',
                    'rundown' => [
                        [
                            '10:00',
                            'Registrasi dan pembukaan',
                        ],
                        [
                            '10:15',
                            'Pengenalan aksara Sunda kuno',
                        ],
                        [
                            '11:00',
                            'Latihan alih aksara terbimbing',
                        ],
                        [
                            '12:00',
                            'Diskusi dan penutup',
                        ],
                    ],
                    'speakers' => [
                        [
                            'Ayi R. Kurnia',
                            'Penulis dan peneliti naskah Sunda, Kiblat Buku',
                        ],
                        [
                            'Ratih Wulandari',
                            'Pengajar filologi, Universitas Padjadjaran',
                        ],
                    ],
                    'notes' => [
                        'Peserta membawa laptop atau buku catatan.',
                        'Lembar kerja naskah disediakan panitia.',
                        'Tidak diperlukan kemampuan membaca aksara sebelumnya.',
                    ],
                ],
            ],
            [
                'title' => 'Bedah Buku & Diskusi Publik: Pendidikan Karakter Berbasis Kearifan Lokal',
                'starts_at' => '2026-11-22 13:30:00',
                'ends_at' => '2026-11-22 16:00:00',
                'location' => 'Aula Pusat Studi Sunda, Bandung',
                'fee' => 0,
                'cover_path' => 'events/event-children-story.jpg',
                'description' => 'Diskusi publik ini membahas buku Pendidikan Karakter Sunda dan cara nilai kearifan lokal dipakai di ruang kelas. Pembahasan diarahkan pada praktik pembelajaran, bukan hanya gagasan.',
                'body' => 'Diskusi publik ini membahas buku Pendidikan Karakter Sunda dan cara nilai kearifan lokal dipakai di ruang kelas. Pembahasan diarahkan pada praktik pembelajaran, bukan hanya gagasan.

Sesi tanya jawab dibuka untuk guru, mahasiswa, dan pengelola komunitas literasi.',
                'details' => [
                    'category' => 'Diskusi Publik',
                    'format' => 'Tatap muka',
                    'organizer' => 'UPI Press',
                    'rundown' => [
                        [
                            '13:30',
                            'Registrasi dan pembukaan',
                        ],
                        [
                            '13:45',
                            'Paparan penulis',
                        ],
                        [
                            '14:45',
                            'Tanggapan penanggap',
                        ],
                        [
                            '15:30',
                            'Tanya jawab dan penutup',
                        ],
                    ],
                    'speakers' => [
                        [
                            'Dr. Cecep Hidayat',
                            'Penulis, UPI Press',
                        ],
                        [
                            'Fajar Ashari',
                            'Praktisi pendidikan dasar, Bandung',
                        ],
                    ],
                    'notes' => [
                        'Terbuka untuk umum tanpa pendaftaran berkelompok.',
                        'Diskusi direkam untuk dokumentasi penyelenggara.',
                    ],
                ],
            ],
            [
                'title' => 'Sarasehan Editor & Penulis: Standarisasi E-Book Berlisensi',
                'starts_at' => '2026-11-28 09:00:00',
                'ends_at' => '2026-11-28 12:00:00',
                'location' => 'Daring via Zoom / Hybrid IKAPI Jabar',
                'fee' => 0,
                'cover_path' => 'events/event-webinar.jpg',
                'description' => 'Sarasehan ini membahas standar berkas e-book yang siap dipasarkan: struktur metadata, penamaan berkas, dan kelengkapan lisensi penerbit.',
                'body' => 'Sarasehan ini membahas standar berkas e-book yang siap dipasarkan: struktur metadata, penamaan berkas, dan kelengkapan lisensi penerbit.

Materi ditujukan bagi editor dan penulis yang menyiapkan naskah untuk katalog digital.',
                'details' => [
                    'category' => 'Webinar',
                    'format' => 'Daring (Zoom)',
                    'organizer' => 'IKAPI Jabar',
                    'rundown' => [
                        [
                            '09:00',
                            'Pembukaan dan pengantar',
                        ],
                        [
                            '09:20',
                            'Standar metadata e-book',
                        ],
                        [
                            '10:30',
                            'Pemeriksaan berkas dan lisensi',
                        ],
                        [
                            '11:30',
                            'Tanya jawab',
                        ],
                    ],
                    'speakers' => [
                        [
                            'H. Asep Ridwan, M.Hum',
                            'Ketua IKAPI Jawa Barat',
                        ],
                        [
                            'Dr. Encep Kosasih',
                            'Editor, Flora Priangan: Arsip Hayati',
                        ],
                    ],
                    'notes' => [
                        'Tautan Zoom dikirim melalui email terdaftar pada hari kegiatan.',
                        'Rekaman tersedia terbatas untuk peserta.',
                    ],
                ],
            ],
        ];

        foreach ($events as $event) {
            $slug = Str::slug($event['title']);
            Event::query()->where('title', $event['title'])->where('slug', '!=', $slug)->delete();

            Event::query()->updateOrCreate(
                ['slug' => $slug],
                $event + [
                    'status' => ContentStatus::Published,
                    'published_at' => $event['starts_at'],
                    'created_by_user_id' => $creatorId,
                ],
            );
        }
    }
}
