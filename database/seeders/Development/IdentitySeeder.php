<?php

namespace Database\Seeders\Development;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\BuyerProfile;
use App\Models\User;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Stable development identities. Login works through the real B6 session
 * authentication; nothing here bypasses the login flow.
 */
class IdentitySeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $password = $this->developmentPassword();
        $passwordHash = Hash::make($password);
        $reset = (bool) config('development-data.reset_credentials', false);

        DB::transaction(function () use ($passwordHash, $reset): void {
            foreach ($this->accounts() as $account) {
                $user = User::query()->where('email', $account['email'])->first();

                if ($user === null) {
                    $user = User::factory()->create([
                        'name' => $account['name'],
                        'email' => $account['email'],
                        'password' => $passwordHash,
                        'email_verified_at' => $account['verified'] ? now() : null,
                        'role' => $account['role'],
                        'status' => $account['status'],
                    ]);
                } else {
                    if ($user->role !== $account['role']) {
                        $this->conflict(sprintf(
                            'Identity conflict: %s exists with role [%s], expected [%s]. Refusing to adopt it.',
                            $account['email'],
                            $user->role->value,
                            $account['role']->value,
                        ));
                    }

                    if ($reset) {
                        $user->password = $passwordHash;
                        $user->save();
                    }
                }

                if ($account['role'] === UserRole::Buyer) {
                    $this->ensureBuyerProfile($user, $account);
                }
            }
        });
    }

    private function developmentPassword(): string
    {
        $password = config('development-data.password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'DEVELOPMENT_SEED_PASSWORD must be set to a local-only value of at least 12 characters before running the development seeder.',
            );
        }

        return $password;
    }

    /**
     * @param  array{email: string, name: string, role: UserRole, status: AccountStatus, verified: bool, phone: string, address: string}  $account
     */
    private function ensureBuyerProfile(User $user, array $account): void
    {
        if (BuyerProfile::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        BuyerProfile::factory()->create([
            'user_id' => $user->id,
            'phone' => $account['phone'],
            'address' => $account['address'],
        ]);
    }

    /**
     * @return array<int, array{email: string, name: string, role: UserRole, status: AccountStatus, verified: bool, phone: string, address: string}>
     */
    private function accounts(): array
    {
        return [
            [
                'email' => DevelopmentData::ADMIN_EMAIL,
                'name' => 'Administrator IKAPI Jawa Barat',
                'role' => UserRole::Admin,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200001',
                'address' => 'Graha IKAPI Jawa Barat, Bandung',
            ],
            [
                'email' => DevelopmentData::BUYER_A_EMAIL,
                'name' => 'Ahmad Hidayat',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '081200000001',
                'address' => 'Jl. Sukajadi No. 12, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::BUYER_B_EMAIL,
                'name' => 'Siti Nurhaliza',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '081200000002',
                'address' => 'Jl. Cihampelas No. 88, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::BUYER_EMPTY_EMAIL,
                'name' => 'Rina Kartika',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '081200000003',
                'address' => 'Jl. Dago No. 45, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::BUYER_INACTIVE_EMAIL,
                'name' => 'Budi Santoso',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Inactive,
                'verified' => true,
                'phone' => '081200000004',
                'address' => 'Jl. Pasteur No. 7, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::BUYER_SUSPENDED_EMAIL,
                'name' => 'Dewi Lestari',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Suspended,
                'verified' => true,
                'phone' => '081200000005',
                'address' => 'Jl. Riau No. 19, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::BUYER_UNVERIFIED_EMAIL,
                'name' => 'Fajar Ashari',
                'role' => UserRole::Buyer,
                'status' => AccountStatus::Active,
                'verified' => false,
                'phone' => '081200000006',
                'address' => 'Jl. Merdeka No. 21, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_A_EMAIL,
                'name' => 'Asep Sunandar',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200002',
                'address' => 'Jl. Cinambo No. 135, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_B_EMAIL,
                'name' => 'Ratna Juwita',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200003',
                'address' => 'Jl. Setiabudi No. 229, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_C_EMAIL,
                'name' => 'Didi Supardi',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200004',
                'address' => 'Jl. Ganesha No. 10, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_D_EMAIL,
                'name' => 'Yayat Sudaryat',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200005',
                'address' => 'Jl. Ahmad Yani No. 61, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_PENDING_EMAIL,
                'name' => 'Syarif Hidayat',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200006',
                'address' => 'Jl. Cipinang Muara III No. 49, Bandung, Jawa Barat',
            ],
            [
                'email' => DevelopmentData::PUBLISHER_REJECTED_EMAIL,
                'name' => 'Nani Darmayanti',
                'role' => UserRole::Publisher,
                'status' => AccountStatus::Active,
                'verified' => true,
                'phone' => '0224200007',
                'address' => 'Jl. Soekarno-Hatta No. 101, Bandung, Jawa Barat',
            ],
        ];
    }
}
