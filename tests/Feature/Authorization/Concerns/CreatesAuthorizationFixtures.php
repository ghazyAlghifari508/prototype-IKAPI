<?php

namespace Tests\Feature\Authorization\Concerns;

use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

/**
 * Test-local identities for B7 authorization tests. B8 will provide real
 * development accounts; these rows never become application seeders.
 */
trait CreatesAuthorizationFixtures
{
    use CreatesModelFixtures;

    protected function activeUser(string $email, string $role = 'buyer', string $status = 'active'): User
    {
        $id = $this->makeUser($email);

        DB::table('users')->where('id', $id)->update([
            'role' => $role,
            'status' => $status,
            'password' => Hash::make('secret-password'),
        ]);

        return User::findOrFail($id);
    }

    /**
     * @return array{0: User, 1: PublisherProfile}
     */
    protected function publisherUser(string $email, string $status = 'approved', string $slug = 'penerbit-user'): array
    {
        $user = $this->activeUser($email, 'publisher');
        $profileId = $this->makePublisher($user->id, $slug);

        DB::table('publisher_profiles')->where('id', $profileId)->update([
            'status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
        ]);

        return [User::findOrFail($user->id), PublisherProfile::findOrFail($profileId)];
    }

    protected function setAccountStatus(User $user, string $status): User
    {
        DB::table('users')->where('id', $user->id)->update(['status' => $status]);

        return $user->refresh();
    }

    protected function makeBankAccount(int $publisherId): int
    {
        return (int) DB::table('publisher_bank_accounts')->insertGetId([
            'publisher_profile_id' => $publisherId,
            'bank_name' => 'BCA',
            'account_number' => '5220394892',
            'account_holder' => 'Penerbit Test',
        ]);
    }

    protected function makeReviewReply(int $reviewId, int $publisherId): int
    {
        return (int) DB::table('review_replies')->insertGetId([
            'review_id' => $reviewId,
            'publisher_profile_id' => $publisherId,
            'body' => 'Terima kasih atas ulasannya.',
        ]);
    }

    protected function makeReadingProgress(int $userId, int $bookId): int
    {
        return (int) DB::table('reading_progress')->insertGetId([
            'user_id' => $userId,
            'book_id' => $bookId,
            'position' => 'bab-1',
            'progress_percent' => 10,
        ]);
    }

    protected function makeBookmark(int $userId, int $bookId, string $position = '1'): int
    {
        return (int) DB::table('bookmarks')->insertGetId([
            'user_id' => $userId,
            'book_id' => $bookId,
            'position' => $position,
        ]);
    }
}
