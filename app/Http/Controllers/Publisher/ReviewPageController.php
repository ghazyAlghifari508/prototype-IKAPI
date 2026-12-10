<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\ReviewReply;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Publisher portal "Ulasan Pembeli" (view: publisher.reviews).
 *
 * Reviews are read from the reviews table, scoped to the books owned by the authenticated
 * publisher profile; every query and mutation is scoped so that a foreign review is never
 * readable or answerable. The single publisher reply per review is upserted, never duplicated.
 */
class ReviewPageController extends Controller
{
    use ResolvesPublisherProfile;

    private const FALLBACK_COVER = 'covers/B01.jpg';

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);

        $reviews = $this->reviews($profile);

        return view('publisher.reviews', [
            'portal' => [
                'serverBacked' => true,
                'reviews' => $reviews,
                'summary' => $this->summary($reviews),
                'endpoints' => [
                    'reply' => route('publisher.reviews.reply', ['review' => '__ID__']),
                ],
            ],
        ]);
    }

    public function reply(Request $request, Review $review): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless($this->ownsReview($profile, $review), 403);

        $request->merge([
            'body' => is_string($request->input('body')) ? trim($request->input('body')) : $request->input('body'),
        ]);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'body.required' => 'Balasan wajib diisi.',
            'body.min' => 'Balasan minimal 3 karakter.',
            'body.max' => 'Balasan maksimal 1000 karakter.',
        ]);

        /** @var ReviewReply $reply */
        $reply = ReviewReply::query()->firstOrNew(['review_id' => $review->id]);
        $exists = $reply->exists;

        $reply->publisher_profile_id = $profile->id;
        $reply->body = $validated['body'];
        $reply->save();

        return response()->json([
            'ok' => true,
            'message' => $exists ? 'Balasan diperbarui.' : 'Balasan tersimpan.',
            'data' => [
                'reply' => [
                    'body' => $reply->body,
                    'content' => $reply->body,
                    'created_at' => $reply->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    'updated_at' => $reply->updated_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    'date' => $this->localDate($reply->updated_at, 'd F Y'),
                ],
            ],
        ]);
    }

    /**
     * Reviews of the books owned by this profile, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function reviews(PublisherProfile $profile): array
    {
        return Review::query()
            ->whereIn('book_id', $profile->books()->select('id'))
            ->with([
                'book:id,publisher_profile_id,title,slug,author_name,cover_path',
                'user:id,name',
                'reply',
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Review $review): array {
                $book = $review->book;
                $reply = $review->reply;
                $date = $review->published_at ?? $review->created_at;

                return [
                    'id' => (int) $review->id,
                    'book' => (string) ($book->title ?? ''),
                    'bookSlug' => (string) ($book->slug ?? ''),
                    'bookAuthor' => (string) ($book->author_name ?? ''),
                    'cover' => asset('assets/ikapi/'.$this->coverPath($book?->cover_path)),
                    'reviewer' => (string) ($review->user->name ?? ''),
                    'rating' => (int) $review->rating,
                    'status' => $review->status->value,
                    'date' => $this->localDate($date, 'd F Y'),
                    'content' => (string) ($review->comment ?? ''),
                    'reply' => $reply === null ? null : [
                        'content' => (string) $reply->body,
                        'date' => $this->localDate($reply->updated_at, 'd F Y'),
                        'created_at' => $this->localDate($reply->created_at, 'Y-m-d H:i:s'),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $reviews
     * @return array{total: int, replied: int, unreplied: int, averageRating: float|null, ratingCounts: array<int, int>}
     */
    private function summary(array $reviews): array
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = collect($reviews);

        $ratingCounts = [];
        foreach (range(1, 5) as $rating) {
            $ratingCounts[$rating] = $rows->where('rating', $rating)->count();
        }

        $total = $rows->count();
        $replied = $rows->filter(fn (array $row): bool => ! empty($row['reply']['content']))->count();
        $average = $rows->avg('rating');

        return [
            'total' => $total,
            'replied' => $replied,
            'unreplied' => $total - $replied,
            'averageRating' => $average === null ? null : round((float) $average, 2),
            'ratingCounts' => $ratingCounts,
        ];
    }

    private function ownsReview(PublisherProfile $profile, Review $review): bool
    {
        return $review->book()
            ->where('publisher_profile_id', $profile->id)
            ->exists();
    }

    private function coverPath(?string $coverPath): string
    {
        return $coverPath === null || $coverPath === '' ? self::FALLBACK_COVER : $coverPath;
    }

    private function localDate(mixed $date, string $format): string
    {
        if ($date === null) {
            return '';
        }

        $local = CarbonImmutable::parse((string) $date)->timezone('Asia/Jakarta');
        $local->locale('id');

        return $local->translatedFormat($format);
    }
}
