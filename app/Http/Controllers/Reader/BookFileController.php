<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Support\Reader\ReaderAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Protected e-book delivery (owner: Falih, C-13 "resolve asset").
 *
 * The file lives on the private `local` disk (storage/app/private), which has no public URL. It is
 * streamed only after the entitlement check, and `books.file_path` is never put in a response body,
 * a header or a log line.
 */
class BookFileController extends Controller
{
    /** Private disk: not linked into public/, no URL generation. */
    private const DISK = 'local';

    public function show(Request $request, ReaderAccess $access, string $book): Response
    {
        $model = $access->authorize($request->user(), $book);

        $path = $model->file_path;
        $disk = Storage::disk(self::DISK);

        try {
            $available = is_string($path) && $path !== '' && $disk->exists($path);
        } catch (Throwable) {
            // e.g. a path-traversal attempt rejected by the filesystem layer: treat as missing.
            $available = false;
        }

        if (! $available) {
            Log::warning('Protected book file is missing.', ['book_id' => $model->id]);

            return $this->missing($request);
        }

        $extension = pathinfo((string) $path, PATHINFO_EXTENSION);
        $name = $model->slug.($extension !== '' ? '.'.$extension : '');

        return $disk->response((string) $path, $name, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function missing(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'code' => 'asset_missing',
                'message' => 'Berkas buku tidak ditemukan.',
            ], 404);
        }

        abort(404);
    }
}
