<?php

namespace Database\Seeders\Development\Support;

use Carbon\CarbonImmutable;

/**
 * Stable identifiers of the shared development dataset.
 *
 * Every cross-domain reference goes through these constants or through the
 * record lookups in ResolvesDevelopmentRecords. No seeder may assume an
 * auto-increment value such as "buyer id 1".
 */
final class DevelopmentData
{
    public const ADMIN_EMAIL = 'admin@example.test';

    public const BUYER_A_EMAIL = 'buyer.a@example.test';

    public const BUYER_B_EMAIL = 'buyer.b@example.test';

    public const BUYER_EMPTY_EMAIL = 'buyer.empty@example.test';

    public const BUYER_INACTIVE_EMAIL = 'buyer.inactive@example.test';

    public const BUYER_SUSPENDED_EMAIL = 'buyer.suspended@example.test';

    public const BUYER_UNVERIFIED_EMAIL = 'buyer.unverified@example.test';

    public const PUBLISHER_A_EMAIL = 'publisher.a@example.test';

    public const PUBLISHER_B_EMAIL = 'publisher.b@example.test';

    public const PUBLISHER_C_EMAIL = 'publisher.c@example.test';

    public const PUBLISHER_D_EMAIL = 'publisher.d@example.test';

    public const PUBLISHER_PENDING_EMAIL = 'publisher.pending@example.test';

    public const PUBLISHER_REJECTED_EMAIL = 'publisher.rejected@example.test';

    public const PUBLISHER_A_SLUG = 'kiblat-buku-utama';

    public const PUBLISHER_B_SLUG = 'upi-press';

    public const PUBLISHER_C_SLUG = 'itb-press';

    public const PUBLISHER_D_SLUG = 'geger-sunten';

    public const PUBLISHER_PENDING_SLUG = 'angkasa-bandung';

    public const PUBLISHER_REJECTED_SLUG = 'pustaka-pelangi';

    public const CATEGORY_SASTRA = 'sastra-fiksi';

    public const CATEGORY_PENDIDIKAN = 'pendidikan';

    public const CATEGORY_BUDAYA = 'budaya-tradisi';

    public const CATEGORY_BISNIS = 'bisnis-ekonomi';

    public const BOOK_LASKAR = 'laskar-aksara-pasundan';

    public const BOOK_PENDIDIKAN_KARAKTER = 'pendidikan-karakter-sunda';

    public const BOOK_BUMI_PARAHYANGAN = 'bumi-parahyangan-narasi-alam';

    public const BOOK_ANTOLOGI_PUISI = 'antologi-puisi-lembayung';

    public const BOOK_JEJAK_SEJARAH = 'menelusuri-jejak-sejarah-priangan';

    public const BOOK_WIRAUSAHA = 'strategi-wirausaha-kreatif-era-digital';

    public const BOOK_KEUANGAN_UMKM = 'manajemen-keuangan-umkm-daerah';

    public const BOOK_KAMUS_SUNDA = 'kamus-undak-usuk-basa-sunda';

    public const BOOK_EKONOMI_KERAKYATAN = 'ekonomi-kerakyatan-jawa-barat';

    public const BOOK_FILSAFAT = 'filsafat-silih-asih-silih-asuh';

    public const BOOK_METODOLOGI = 'metodologi-penelitian-bahasa-daerah';

    public const BOOK_CERPEN = 'kumpulan-cerpen-pasundan-kiwari';

    public const BOOK_DRAFT_NASKAH = 'naskah-sunda-kuno-teori-dan-praktik';

    public const BOOK_DRAFT_PEMASARAN = 'strategi-pemasaran-buku-digital';

    public const BOOK_TAKEN_DOWN = 'panduan-literasi-digital-sekolah';

    public const BOOK_ARCHIVED = 'cerita-rakyat-priangan-untuk-anak';

    public const ORDER_AWAITING = 'DEV-ORD-0001';

    public const ORDER_PAID = 'DEV-ORD-0002';

    public const ORDER_FAILED = 'DEV-ORD-0003';

    public const ORDER_EXPIRED = 'DEV-ORD-0004';

    public const ORDER_CANCELLED = 'DEV-ORD-0005';

    public const ORDER_RETRY = 'DEV-ORD-0006';

    public const ORDER_MULTI_PUBLISHER = 'DEV-ORD-0007';

    public const ORDER_OTHER_BUYER = 'DEV-ORD-0008';

    public const ORDER_AVAILABLE_EARNING = 'DEV-ORD-0009';

    public const ORDER_SECOND_REVIEW = 'DEV-ORD-0010';

    public const PAYMENT_PENDING = 'DEV-PAY-0001';

    public const PAYMENT_PAID = 'DEV-PAY-0002';

    public const PAYMENT_FAILED = 'DEV-PAY-0003';

    public const PAYMENT_EXPIRED = 'DEV-PAY-0004';

    public const PAYMENT_CANCELLED = 'DEV-PAY-0005';

    public const PAYMENT_RETRY_FAILED = 'DEV-PAY-0006';

    public const PAYMENT_RETRY_EXPIRED = 'DEV-PAY-0007';

    public const PAYMENT_RETRY_PENDING = 'DEV-PAY-0008';

    public const PAYMENT_MULTI_PUBLISHER = 'DEV-PAY-0009';

    public const PAYMENT_OTHER_BUYER = 'DEV-PAY-0010';

    public const PAYMENT_AVAILABLE_EARNING = 'DEV-PAY-0011';

    public const PAYMENT_SECOND_REVIEW = 'DEV-PAY-0012';

    public const WITHDRAWAL_COMPLETED_AMOUNT = 45000;

    public const WITHDRAWAL_REQUESTED_AMOUNT = 42000;

    public const WITHDRAWAL_APPROVED_AMOUNT = 58000;

    public const WITHDRAWAL_UNDER_REVIEW_AMOUNT = 74000;

    public const WITHDRAWAL_REJECTED_AMOUNT = 25000;

    public const HISTORICAL_BOOK_PRICE = 42000;

    /**
     * Anchored clock for one connected dataset. Tests freeze the clock; local
     * runs use now unless DEVELOPMENT_SEED_REFERENCE_TIME pins it.
     */
    public static function referenceTime(): CarbonImmutable
    {
        $configured = config('development-data.reference_time');

        if (is_string($configured) && trim($configured) !== '') {
            return CarbonImmutable::parse($configured);
        }

        return CarbonImmutable::now();
    }
}
