<?php

namespace Database\Seeders\Development\Concerns;

use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\Development\Support\DevelopmentDataConflict;
use Illuminate\Database\Eloquent\Model;

/**
 * Explicit cross-seeder lookups by stable business identifiers.
 *
 * A missing dependency is always a hard failure; the seeder never falls back
 * to "the first available user" or creates an unrelated replacement record.
 */
trait ResolvesDevelopmentRecords
{
    protected function userByEmail(string $email): User
    {
        return $this->requireRecord(
            User::query()->where('email', $email)->first(),
            "User [{$email}] is missing. Run IdentitySeeder before this seeder.",
        );
    }

    protected function publisherBySlug(string $slug): PublisherProfile
    {
        return $this->requireRecord(
            PublisherProfile::query()->where('slug', $slug)->first(),
            "Publisher profile [{$slug}] is missing. Run PublisherSeeder before this seeder.",
        );
    }

    protected function bookBySlug(string $slug): Book
    {
        return $this->requireRecord(
            Book::query()->where('slug', $slug)->first(),
            "Book [{$slug}] is missing. Run CatalogSeeder before this seeder.",
        );
    }

    protected function orderByReference(string $reference): Order
    {
        return $this->requireRecord(
            Order::query()->where('reference', $reference)->first(),
            "Order [{$reference}] is missing. Run CommerceSeeder before this seeder.",
        );
    }

    protected function paymentByReference(string $reference): Payment
    {
        return $this->requireRecord(
            Payment::query()->where('merchant_reference', $reference)->first(),
            "Payment [{$reference}] is missing. Run CommerceSeeder before this seeder.",
        );
    }

    protected function withdrawalForPublisher(PublisherProfile $publisher, int $amount): Withdrawal
    {
        return $this->requireRecord(
            Withdrawal::query()
                ->where('publisher_profile_id', $publisher->id)
                ->where('amount', $amount)
                ->first(),
            "Withdrawal {$publisher->slug}/{$amount} is missing. Run FinanceSeeder before this seeder.",
        );
    }

    protected function conflict(string $message): never
    {
        throw new DevelopmentDataConflict($message);
    }

    protected function warn(string $message): void
    {
        if ($this->command !== null) {
            $this->command->warn($message);
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  TModel|null  $record
     * @return TModel
     */
    private function requireRecord(?Model $record, string $message): Model
    {
        if ($record === null) {
            $this->conflict($message);
        }

        return $record;
    }
}
