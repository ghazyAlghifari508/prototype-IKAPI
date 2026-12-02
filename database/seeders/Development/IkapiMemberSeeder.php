<?php

namespace Database\Seeders\Development;

use App\Models\IkapiMember;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;

/**
 * Synthetic IKAPI member registry for local development and tests.
 *
 * The names and numbers below are fictional placeholders (format NNN/JBA/YYYY). Production must be loaded from
 * the official IKAPI Jawa Barat membership list instead; this seeder is only reachable through the guarded
 * DevelopmentSeeder (or by name on a verified local database).
 *
 *     php artisan db:seed --class="Database\Seeders\Development\IkapiMemberSeeder"
 */
class IkapiMemberSeeder extends Seeder
{
    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = now();
        $rows = [];

        foreach ($this->members() as [$number, $name, $city]) {
            $rows[] = [
                'member_number' => $number,
                'publisher_name' => $name,
                'city' => $city,
                'status' => IkapiMember::STATUS_ACTIVE,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        IkapiMember::query()->upsert($rows, ['member_number'], ['publisher_name', 'city', 'status', 'updated_at']);
    }

    /**
     * The first six rows mirror the publishers of PublisherSeeder so their numbers resolve in the registry.
     *
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function members(): array
    {
        return [
            ['042/JBA/2018', 'Kiblat Buku Utama', 'Kota Bandung'],
            ['018/JBA/2012', 'UPI Press', 'Kota Bandung'],
            ['105/JBA/2005', 'ITB Press', 'Kota Bandung'],
            ['077/JBA/2015', 'Geger Sunten', 'Kota Bandung'],
            ['021/JBA/2019', 'CV Angkasa Bandung', 'Kota Bandung'],
            ['088/JBA/2020', 'Pustaka Pelangi', 'Kota Bandung'],

            ['001/JBA/2001', 'Penerbit Sinar Pustaka Parahyangan', 'Kota Bandung'],
            ['003/JBA/2002', 'Rosda Cipta Nusantara', 'Kota Bandung'],
            ['007/JBA/2003', 'Remaja Literasi Utama', 'Kota Bandung'],
            ['011/JBA/2004', 'Pustaka Setia Priangan', 'Kota Bandung'],
            ['014/JBA/2006', 'Alfabeta Wacana', 'Kota Bandung'],
            ['019/JBA/2007', 'Mizan Pelita Kata', 'Kota Bandung'],
            ['023/JBA/2008', 'Kaifa Aksara Jabar', 'Kota Bandung'],
            ['027/JBA/2008', 'Humaniora Citra Sunda', 'Kota Bandung'],
            ['031/JBA/2009', 'Angkasa Cendekia', 'Kota Bandung'],
            ['034/JBA/2010', 'Yrama Widya Pustaka', 'Kota Bandung'],
            ['038/JBA/2010', 'Pustaka Jaya Parahyangan', 'Kota Bandung'],
            ['041/JBA/2011', 'Nuansa Cendekia Bandung', 'Kota Bandung'],
            ['045/JBA/2012', 'Salamadani Pustaka Semesta', 'Kota Bandung'],
            ['049/JBA/2013', 'Tarsito Buku Nusantara', 'Kota Bandung'],
            ['052/JBA/2013', 'Sega Arsy Media', 'Kota Bandung'],
            ['056/JBA/2014', 'Pustaka Rumah Aksara', 'Kabupaten Bandung'],
            ['059/JBA/2014', 'Kalam Hidup Ciwidey', 'Kabupaten Bandung'],
            ['063/JBA/2015', 'Gunung Djati Publishing', 'Kota Bandung'],
            ['066/JBA/2016', 'Cendekia Sunda Press', 'Kota Cimahi'],
            ['069/JBA/2016', 'Wahana Ilmu Priangan', 'Kota Cimahi'],
            ['072/JBA/2017', 'Lintang Pustaka Garut', 'Kabupaten Garut'],
            ['075/JBA/2017', 'Galuh Aksara Ciamis', 'Kabupaten Ciamis'],
            ['079/JBA/2018', 'Pasundan Kata Tasikmalaya', 'Kota Tasikmalaya'],
            ['082/JBA/2018', 'Cirebon Literasi Mandiri', 'Kota Cirebon'],
            ['085/JBA/2019', 'Bogor Pustaka Cendekia', 'Kota Bogor'],
            ['090/JBA/2019', 'Sukabumi Buku Nusantara', 'Kota Sukabumi'],
            ['093/JBA/2020', 'Depok Cerdas Media', 'Kota Depok'],
            ['096/JBA/2020', 'Bekasi Literasi Prima', 'Kota Bekasi'],
            ['099/JBA/2021', 'Karawang Aksara Bangsa', 'Kabupaten Karawang'],
            ['102/JBA/2021', 'Purwakarta Pustaka Jabar', 'Kabupaten Purwakarta'],
            ['108/JBA/2022', 'Sumedang Kata Kreatif', 'Kabupaten Sumedang'],
            ['111/JBA/2022', 'Subang Edukasi Media', 'Kabupaten Subang'],
            ['114/JBA/2023', 'Indramayu Literasi Bahari', 'Kabupaten Indramayu'],
            ['117/JBA/2023', 'Majalengka Cipta Buku', 'Kabupaten Majalengka'],
            ['120/JBA/2024', 'Kuningan Pustaka Cerdas', 'Kabupaten Kuningan'],
            ['123/JBA/2024', 'Banjar Wacana Nusantara', 'Kota Banjar'],
        ];
    }
}
