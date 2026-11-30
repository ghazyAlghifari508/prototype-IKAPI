<?php

namespace Database\Seeders\Development;

use App\Enums\PublisherStatus;
use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publisher profiles, approval history and synthetic destination accounts.
 * Approval state is written through factories because it is a trusted
 * attribute in the model (B3 C-24); no seeder loosens mass assignment.
 */
class PublisherSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $admin = $this->userByEmail(DevelopmentData::ADMIN_EMAIL);

        DB::transaction(function () use ($admin): void {
            foreach ($this->publishers() as $spec) {
                $user = $this->userByEmail($spec['email']);
                $profile = PublisherProfile::query()->where('slug', $spec['slug'])->first();

                if ($profile === null) {
                    $profile = PublisherProfile::factory()->create([
                        'user_id' => $user->id,
                        'publisher_name' => $spec['name'],
                        'slug' => $spec['slug'],
                        'pic_name' => $spec['pic'],
                        'phone' => $spec['phone'],
                        'address' => $spec['address'],
                        'ikapi_member_number' => $spec['ikapi'],
                        'status' => $spec['status'],
                        'approved_at' => $spec['status'] === PublisherStatus::Approved
                            ? DevelopmentData::referenceTime()->subDays($spec['approved_days_ago'])
                            : null,
                    ]);
                } else {
                    if ($profile->user_id !== $user->id) {
                        $this->conflict(sprintf(
                            'Publisher slug [%s] is already owned by user #%d, expected user #%d. Refusing to adopt it.',
                            $spec['slug'],
                            $profile->user_id,
                            $user->id,
                        ));
                    }

                    if ($profile->status !== $spec['status']) {
                        $this->warn(sprintf(
                            'Publisher [%s] already exists with status [%s] (dataset expects [%s]); preserving the developer-modified record.',
                            $spec['slug'],
                            $profile->status->value,
                            $spec['status']->value,
                        ));
                    }
                }

                if ($spec['status'] === PublisherStatus::Approved) {
                    $this->ensureBankAccount($profile, $spec['bank']);
                }

                $this->ensureVerification($profile, $spec, $admin->id);
            }
        });
    }

    /**
     * @param  array{bank: string, account: string, holder: string}  $bank
     */
    private function ensureBankAccount(PublisherProfile $profile, array $bank): void
    {
        if (PublisherBankAccount::query()->where('publisher_profile_id', $profile->id)->exists()) {
            return;
        }

        PublisherBankAccount::factory()->create([
            'publisher_profile_id' => $profile->id,
            'bank_name' => $bank['bank'],
            'account_number' => $bank['account'],
            'account_holder' => $bank['holder'],
            'is_primary' => true,
            'verified_at' => DevelopmentData::referenceTime()->subDays(10),
        ]);
    }

    /**
     * @param  array{status: PublisherStatus, verification_reason: ?string, approved_days_ago: int}  $spec
     */
    private function ensureVerification(PublisherProfile $profile, array $spec, int $adminId): void
    {
        $decision = match ($spec['status']) {
            PublisherStatus::Approved => 'approved',
            PublisherStatus::Rejected => 'rejected',
            PublisherStatus::Pending => null,
        };

        if ($decision === null) {
            return;
        }

        if (PublisherVerification::query()
            ->where('publisher_profile_id', $profile->id)
            ->where('decision', $decision)
            ->exists()) {
            return;
        }

        PublisherVerification::factory()->create([
            'publisher_profile_id' => $profile->id,
            'decision' => $decision,
            'reason' => $spec['verification_reason'],
            'reviewed_by_user_id' => $adminId,
            'reviewed_at' => DevelopmentData::referenceTime()->subDays($spec['approved_days_ago']),
        ]);
    }

    /**
     * @return array<int, array{
     *     email: string,
     *     slug: string,
     *     name: string,
     *     pic: string,
     *     phone: string,
     *     address: string,
     *     ikapi: string,
     *     status: PublisherStatus,
     *     approved_days_ago: int,
     *     verification_reason: ?string,
     *     bank: array{bank: string, account: string, holder: string}
     * }>
     */
    private function publishers(): array
    {
        return [
            [
                'email' => DevelopmentData::PUBLISHER_A_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_A_SLUG,
                'name' => 'Kiblat Buku Utama',
                'pic' => 'Asep Sunandar',
                'phone' => '0227834112',
                'address' => 'Jl. Cinambo No. 135, Cisaranten Wetan, Bandung 40294',
                'ikapi' => '042/JBA/2018',
                'status' => PublisherStatus::Approved,
                'approved_days_ago' => 120,
                'verification_reason' => null,
                'bank' => ['bank' => 'BCA', 'account' => '880100000001', 'holder' => 'Kiblat Buku Utama'],
            ],
            [
                'email' => DevelopmentData::PUBLISHER_B_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_B_SLUG,
                'name' => 'UPI Press',
                'pic' => 'Ratna Juwita',
                'phone' => '0222013164',
                'address' => 'Jl. Setiabudi No. 229, Bandung 40154',
                'ikapi' => '018/JBA/2012',
                'status' => PublisherStatus::Approved,
                'approved_days_ago' => 100,
                'verification_reason' => null,
                'bank' => ['bank' => 'Mandiri', 'account' => '130000000002', 'holder' => 'UPI Press'],
            ],
            [
                'email' => DevelopmentData::PUBLISHER_C_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_C_SLUG,
                'name' => 'ITB Press',
                'pic' => 'Didi Supardi',
                'phone' => '0222500935',
                'address' => 'Jl. Ganesha No. 10, Bandung 40132',
                'ikapi' => '105/JBA/2005',
                'status' => PublisherStatus::Approved,
                'approved_days_ago' => 90,
                'verification_reason' => null,
                'bank' => ['bank' => 'BNI', 'account' => '460000000003', 'holder' => 'ITB Press'],
            ],
            [
                'email' => DevelopmentData::PUBLISHER_D_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_D_SLUG,
                'name' => 'Geger Sunten',
                'pic' => 'Yayat Sudaryat',
                'phone' => '0226031450',
                'address' => 'Jl. Ahmad Yani No. 61, Bandung 40115',
                'ikapi' => '077/JBA/2015',
                'status' => PublisherStatus::Approved,
                'approved_days_ago' => 75,
                'verification_reason' => null,
                'bank' => ['bank' => 'BRI', 'account' => '020000000004', 'holder' => 'Geger Sunten'],
            ],
            [
                'email' => DevelopmentData::PUBLISHER_PENDING_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_PENDING_SLUG,
                'name' => 'CV Angkasa Bandung',
                'pic' => 'Syarif Hidayat',
                'phone' => '0224205450',
                'address' => 'Jl. Merdeka No. 42, Bandung 40117',
                'ikapi' => '021/JBA/2019',
                'status' => PublisherStatus::Pending,
                'approved_days_ago' => 0,
                'verification_reason' => null,
                'bank' => ['bank' => 'BCA', 'account' => '000000000000', 'holder' => 'CV Angkasa Bandung'],
            ],
            [
                'email' => DevelopmentData::PUBLISHER_REJECTED_EMAIL,
                'slug' => DevelopmentData::PUBLISHER_REJECTED_SLUG,
                'name' => 'Pustaka Pelangi',
                'pic' => 'Nani Darmayanti',
                'phone' => '0227301122',
                'address' => 'Jl. Soekarno-Hatta No. 101, Bandung 40235',
                'ikapi' => '088/JBA/2020',
                'status' => PublisherStatus::Rejected,
                'approved_days_ago' => 15,
                'verification_reason' => 'Dokumen legalitas dan nomor keanggotaan IKAPI belum dapat diverifikasi.',
                'bank' => ['bank' => 'BNI', 'account' => '000000000000', 'holder' => 'Pustaka Pelangi'],
            ],
        ];
    }
}
