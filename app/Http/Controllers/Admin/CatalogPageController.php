<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\ContentReport;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Administrator "Pengawasan Katalog" page. Pending book reports and the platform catalog are read
 * from MySQL; the moderation decisions themselves are applied by ModerationController, whose URLs
 * are handed to the page as endpoint templates.
 */
class CatalogPageController extends Controller
{
    /** content_reports.reason code -> the Indonesian label this screen displays. */
    private const REASON_LABELS = [
        'broken_file' => 'Berkas E-Book Bermasalah',
        'inaccurate' => 'Metadata Tidak Sesuai',
        'inappropriate' => 'Konten Tidak Pantas',
        'copyright' => 'Dugaan Hak Cipta',
        'other' => 'Lainnya',
    ];

    public function index(): View
    {
        return view('admin.catalog', [
            'portal' => [
                'reports' => $this->reports(),
                'catalog' => $this->catalog(),
                'endpoints' => [
                    'dismiss' => route('admin.reports.dismiss', ['report' => '__ID__']),
                    'action' => route('admin.reports.action', ['report' => '__ID__']),
                    'takedown' => route('admin.books.takedown', ['book' => '__ID__']),
                    'restore' => route('admin.books.restore', ['book' => '__ID__']),
                ],
            ],
        ]);
    }

    /**
     * Every pending book report, newest first, shaped for the report table and its drawer.
     *
     * @return array<int, array<string, mixed>>
     */
    private function reports(): array
    {
        /** @var Collection<int, ContentReport> $reports */
        $reports = ContentReport::query()
            ->where('target_type', 'book')
            ->where('status', ReportStatus::Pending)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        /** @var Collection<int, Book> $books */
        $books = Book::query()
            ->with('publisherProfile')
            ->whereIn('id', $reports->pluck('target_id')->unique()->values())
            ->get()
            ->keyBy('id');

        return $reports->map(function (ContentReport $report) use ($books): array {
            $book = $books->get((int) $report->target_id);
            $publisher = $book?->publisherProfile;
            $created = $report->created_at === null
                ? null
                : CarbonImmutable::parse((string) $report->created_at)->timezone('Asia/Jakarta');

            if ($created !== null) {
                $created->locale('id');
            }

            $memberNumber = (string) ($publisher->ikapi_member_number ?? '');

            return [
                'id' => 'LPR-'.str_pad((string) $report->id, 4, '0', STR_PAD_LEFT),
                'reportId' => (int) $report->id,
                'bookId' => $book === null ? (int) $report->target_id : (int) $book->id,
                'book' => (string) ($book->title ?? 'Buku tidak ditemukan'),
                'author' => (string) ($book->author_name ?? '-'),
                'isbn' => (string) ($book->isbn ?? '-'),
                'publisher' => (string) ($publisher->publisher_name ?? '-'),
                'publisherMeta' => $memberNumber === '' ? 'Anggota IKAPI' : 'Anggota IKAPI '.$memberNumber,
                'type' => self::REASON_LABELS[$report->reason] ?? (string) $report->reason,
                'date' => $created?->format('Y-m-d') ?? '',
                'dateText' => $created === null ? '' : $created->translatedFormat('d M Y, H:i').' WIB',
                'format' => $this->formatLabel($book),
                'notes' => (string) ($report->details ?? ''),
                'pubStatus' => $book?->status === BookStatus::Published ? 'terbit' : 'nonaktif',
                'reportStatus' => 'baru',
                'decision' => '',
            ];
        })->values()->all();
    }

    /**
     * Books in the platform catalog (published or taken down) with their paid sales volume.
     *
     * @return array<int, array<string, mixed>>
     */
    private function catalog(): array
    {
        /** @var Collection<int, Book> $books */
        $books = Book::query()
            ->with('publisherProfile')
            ->whereIn('status', [BookStatus::Published, BookStatus::TakenDown])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $sold = [];

        OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Paid)
            ->groupBy('order_items.book_id')
            ->selectRaw('order_items.book_id as book_id, SUM(order_items.quantity) as sold')
            ->get()
            ->each(function (OrderItem $row) use (&$sold): void {
                $sold[(int) $row->book_id] = (int) $row->getAttribute('sold');
            });

        return $books->map(fn (Book $book): array => [
            'id' => (int) $book->id,
            'book' => (string) $book->title,
            'author' => (string) $book->author_name,
            'publisher' => (string) ($book->publisherProfile->publisher_name ?? '-'),
            'price' => (int) $book->price,
            'sold' => $sold[(int) $book->id] ?? 0,
            'format' => $this->formatLabel($book),
            'status' => $book->status === BookStatus::Published ? 'terbit' : 'nonaktif',
        ])->values()->all();
    }

    /**
     * Reader-facing "format" of one book: the uploaded file type plus its page count, or "-" when
     * neither is recorded. The stored path itself never leaves the server.
     */
    private function formatLabel(?Book $book): string
    {
        $parts = [];
        $path = $book?->file_path;

        if (is_string($path) && $path !== '') {
            $extension = strtoupper(pathinfo($path, PATHINFO_EXTENSION));

            if ($extension !== '') {
                $parts[] = $extension;
            }
        }

        if ($book?->page_count !== null) {
            $parts[] = $book->page_count.' halaman';
        }

        return $parts === [] ? '-' : implode(' - ', $parts);
    }
}
