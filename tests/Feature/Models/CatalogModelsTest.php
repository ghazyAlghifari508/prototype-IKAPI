<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('links a book to its publisher and only that publisher sees it', function () {
    $publisherA = $this->makePublisher(null, 'penerbit-a');
    $publisherB = $this->makePublisher(null, 'penerbit-b');
    $this->makeBook($publisherA, 'buku-a');
    $this->makeBook($publisherB, 'buku-b');

    $bookA = Book::where('slug', 'buku-a')->firstOrFail();

    expect($bookA->publisherProfile->id)->toBe($publisherA)
        ->and(Book::ownedBy($publisherA)->pluck('slug')->all())->toBe(['buku-a'])
        ->and(Book::ownedBy($publisherB)->pluck('slug')->all())->toBe(['buku-b'])
        ->and($bookA->publisherProfile->books()->count())->toBe(1);
});

it('exposes the book-category pivot with is_primary', function () {
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $sastra = $this->makeCategory('sastra');
    $sejarah = $this->makeCategory('sejarah');
    DB::table('book_categories')->insert([
        ['book_id' => $book, 'category_id' => $sastra, 'is_primary' => true],
        ['book_id' => $book, 'category_id' => $sejarah, 'is_primary' => false],
    ]);

    $model = Book::with('categories')->findOrFail($book);
    $categories = $model->categories->keyBy('id');

    expect($model->categories)->toHaveCount(2)
        ->and((bool) $categories[$sastra]->pivot->is_primary)->toBeTrue()
        ->and((bool) $categories[$sejarah]->pivot->is_primary)->toBeFalse()
        ->and($categories[$sastra]->books()->count())->toBe(1);
});

it('filters published books without treating drafts as visible', function () {
    $publisher = $this->makePublisher();
    $published = $this->makeBook($publisher, 'buku-published');
    $draft = $this->makeBook($publisher, 'buku-draft');
    Book::whereKey($published)->update(['status' => 'published']);
    Book::whereKey($draft)->update(['status' => 'draft']);

    expect(Book::published()->pluck('slug')->all())->toBe(['buku-published'])
        ->and(Book::findOrFail($draft)->status)->toBe(BookStatus::Draft);
});

it('casts money to integers and hides the protected e-book path', function () {
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    Book::whereKey($book)->update(['file_path' => 'private/books/test.pdf', 'price' => 45000]);

    $model = Book::findOrFail($book);

    expect($model->price)->toBeInt()->toBe(45000)
        ->and($model->discount_percent)->toBeInt()
        ->and($model->toArray())->not->toHaveKey('file_path');
});

it('returns a category with the books that reference it', function () {
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $category = $this->makeCategory('budaya');
    DB::table('book_categories')->insert(['book_id' => $book, 'category_id' => $category]);

    expect(Category::findOrFail($category)->books->pluck('id')->all())->toBe([$book]);
});
