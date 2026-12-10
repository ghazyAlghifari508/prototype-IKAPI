<?php

namespace App\Services\Reader;

use App\Models\Book;
use Carbon\CarbonImmutable;

/**
 * Reader pages for one book, built from that book's own persisted content.
 *
 * The demo catalogue has no real EPUB/PDF payloads, so pages are generated from the book's
 * `description` plus its own metadata. Nothing is shared between books: two books never render
 * the same page list, and the page count is whatever the book's content produces (never a
 * hardcoded 268, never a client-supplied value).
 *
 * If a real readable asset is stored later, replace `pages()` with the asset reader; the
 * controller/service contract (list of pages + total) stays the same.
 */
final class BookReaderContent
{
    private const PARAGRAPH_CHUNK = 1200;

    /**
     * @return list<array{pageNumber: int, chapter: string, chapterTitle: string, contentHtml: string}>
     */
    public function pages(Book $book): array
    {
        $sections = $this->sections($book);
        $pages = [];
        $pageNumber = 1;

        foreach ($sections as $section) {
            foreach ($section['blocks'] as $index => $block) {
                $pages[] = [
                    'pageNumber' => $pageNumber,
                    'chapter' => $section['chapter'],
                    'chapterTitle' => $section['title'],
                    'contentHtml' => $this->html($book, $section, $index, count($section['blocks']), $block),
                ];

                $pageNumber++;
            }
        }

        if ($pages === []) {
            $pages[] = [
                'pageNumber' => 1,
                'chapter' => 'TENTANG BUKU',
                'chapterTitle' => (string) $book->title,
                'contentHtml' => '<p class="mb-4">Isi buku ini belum tersedia.</p>',
            ];
        }

        return $pages;
    }

    public function totalPages(Book $book): int
    {
        return count($this->pages($book));
    }

    /**
     * @return list<array{chapter: string, title: string, blocks: list<string>}>
     */
    private function sections(Book $book): array
    {
        $sections = [];

        $frontMatter = array_filter([
            'Penulis: '.$book->author_name,
            'Penerbit: '.(string) ($book->publisherProfile->publisher_name ?? '-'),
            $book->published_at === null ? null : 'Tahun: '.CarbonImmutable::parse((string) $book->published_at)->year,
            $book->page_count === null ? null : 'Tebal: '.$book->page_count.' halaman',
            $book->isbn === null ? null : 'ISBN: '.$book->isbn,
        ]);

        $sections[] = [
            'chapter' => 'TENTANG BUKU',
            'title' => (string) $book->title,
            'blocks' => ['<ul class="mb-4 space-y-1 list-disc pl-5">'.implode('', array_map(
                static fn (string $line): string => '<li>'.e($line).'</li>',
                array_values($frontMatter),
            )).'</ul>'],
        ];

        $description = trim((string) $book->description);

        if ($description !== '') {
            $paragraphs = preg_split('/\R{2,}/', $description) ?: [];
            $blocks = [];

            foreach ($paragraphs as $paragraph) {
                $paragraph = trim((string) $paragraph);

                if ($paragraph === '') {
                    continue;
                }

                foreach ($this->chunk($paragraph) as $chunk) {
                    $blocks[] = '<p class="mb-4">'.e($chunk).'</p>';
                }
            }

            if ($blocks !== []) {
                $sections[] = [
                    'chapter' => 'SINOPSIS',
                    'title' => 'Ringkasan '.$book->title,
                    'blocks' => $blocks,
                ];
            }
        }

        return $sections;
    }

    /**
     * @return list<string>
     */
    private function chunk(string $text): array
    {
        if (mb_strlen($text) <= self::PARAGRAPH_CHUNK) {
            return [$text];
        }

        $chunks = [];
        $remaining = $text;

        while (mb_strlen($remaining) > self::PARAGRAPH_CHUNK) {
            $slice = mb_substr($remaining, 0, self::PARAGRAPH_CHUNK);
            $break = mb_strrpos($slice, ' ');
            $cut = $break === false || $break < self::PARAGRAPH_CHUNK / 2 ? self::PARAGRAPH_CHUNK : $break;

            $chunks[] = rtrim(mb_substr($remaining, 0, $cut));
            $remaining = ltrim(mb_substr($remaining, $cut));
        }

        if ($remaining !== '') {
            $chunks[] = $remaining;
        }

        return $chunks;
    }

    /**
     * @param  array{chapter: string, title: string, blocks: list<string>}  $section
     */
    private function html(Book $book, array $section, int $index, int $total, string $block): string
    {
        $heading = $index === 0
            ? '<header class="mb-8 text-center font-sans"><p class="text-[11px] font-bold text-primary uppercase tracking-wider">'.e($section['chapter']).'</p>'
                .'<h2 class="text-[24px] sm:text-[28px] font-bold theme-text tracking-tight leading-tight mt-1">'.e($section['title']).'</h2></header>'
            : '<h2 class="text-[20px] sm:text-[22px] font-bold theme-text tracking-tight mt-8 mb-4">'.e($book->title).' &mdash; lanjutan '.($index + 1).' dari '.$total.'</h2>';

        return $heading.$block;
    }
}
