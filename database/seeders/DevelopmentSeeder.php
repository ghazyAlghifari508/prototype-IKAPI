<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BuyerProfile;
use App\Models\PublisherProfile;
use App\Models\User;
use Database\Seeders\Development\IkapiMemberSeeder;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Simple development accounts.
 *
 *     php artisan db:seed --class=DevelopmentSeeder
 *
 * Three accounts, one per role. The password is intentionally trivial and the
 * safety guard still refuses to run anywhere except an allow-listed local
 * MySQL database.
 */
class DevelopmentSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        DB::transaction(function (): void {
            $this->call([
                RegionSeeder::class,
                IkapiMemberSeeder::class,
            ]);

            $this->seedAccount('admin@email.com', 'Admin', UserRole::Admin);
            $this->seedAccount('pembeli@email.com', 'Pembeli', UserRole::Buyer);
            $this->seedAccount('penerbit@email.com', 'Penerbit', UserRole::Publisher);
            $this->seedDemoBooks();
        });

        $this->command?->info(
            'Akun development siap: admin@email.com, pembeli@email.com, penerbit@email.com (password: '.self::PASSWORD.').',
        );
    }

    /**
     * Two synthetic catalog rows used by the prototype cart and payment demo.
     * The file paths are placeholders; no real protected e-book asset is exposed.
     */
    private function seedDemoBooks(): void
    {
        $publisher = PublisherProfile::query()->where('slug', 'penerbit-utama')->first();

        if (! $publisher instanceof PublisherProfile) {
            return;
        }

        $books = [
            [
                'title' => 'Laskar Aksara Pasundan',
                'slug' => 'laskar-aksara-pasundan',
                'author_name' => 'Ayi R. Kurnia',
                'price' => 45000,
                'cover_path' => 'covers/laskar-aksara-pasundan.jpg',
                'file_path' => 'demo/ebooks/laskar-aksara-pasundan.pdf',
                'page_count' => 268,
            ],
            [
                'title' => 'Pendidikan Karakter Sunda',
                'slug' => 'pendidikan-karakter-sunda',
                'author_name' => 'Dr. Cecep Hidayat',
                'price' => 58000,
                'cover_path' => 'covers/B02.jpg',
                'file_path' => 'demo/ebooks/pendidikan-karakter-sunda.pdf',
                'page_count' => 240,
            ],
        ];

        foreach ($books as $attributes) {
            Book::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                $attributes + [
                    'publisher_profile_id' => $publisher->id,
                    'status' => BookStatus::Published,
                    'published_at' => now(),
                ],
            );
        }

        // Focused data correction: existing demo books without a readable asset path
        // inherit a per-book synthetic demo path so the cart/checkout can accept them.
        // Only the path is filled; status, price and publisher are left untouched.
        Book::query()
            ->where('status', BookStatus::Published->value)
            ->where(static fn ($query) => $query->whereNull('file_path')->orWhere('file_path', ''))
            ->get()
            ->each(static function (Book $book): void {
                $book->forceFill(['file_path' => 'demo/ebooks/'.$book->slug.'.pdf'])->save();
            });
    }

    private function seedAccount(string $email, string $name, UserRole $role): void
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'role' => $role,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ])->save();

        if ($role === UserRole::Buyer) {
            BuyerProfile::query()->firstOrCreate(['user_id' => $user->id]);

            return;
        }

        if ($role === UserRole::Publisher) {
            PublisherProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'publisher_name' => $name,
                    'slug' => 'penerbit-utama',
                    'pic_name' => $name,
                    'status' => PublisherStatus::Approved,
                    'approved_at' => now(),
                ],
            );
        }
    }
}
