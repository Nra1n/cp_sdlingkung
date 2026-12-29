<?php

namespace Database\Seeders;

use App\Models\Gallery;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['title' => 'Gedung Sekolah', 'category' => 'Fasilitas', 'images' => ['images/seed/sekolah.jpg'], 'description' => 'Tampak depan gedung SDN Lingkung.'],
            ['title' => 'Kegiatan Belajar di Kelas', 'category' => 'Pembelajaran', 'images' => ['images/seed/kelas.jpg', 'images/seed/belajar.jpg', 'images/seed/hero.jpg'], 'description' => 'Suasana pembelajaran interaktif di ruang kelas.'],
            ['title' => 'Perpustakaan Sekolah', 'category' => 'Fasilitas', 'images' => ['images/seed/perpustakaan.jpg'], 'description' => 'Koleksi buku bacaan untuk mendukung gerakan literasi.'],
            ['title' => 'Senam Pagi Bersama', 'category' => 'Kegiatan', 'images' => ['images/seed/kegiatan.jpg', 'images/seed/siswa.jpg'], 'description' => 'Kegiatan senam pagi untuk menjaga kebugaran siswa.'],
            ['title' => 'Belajar Kelompok', 'category' => 'Pembelajaran', 'images' => ['images/seed/belajar.jpg', 'images/seed/kelas.jpg'], 'description' => 'Siswa berdiskusi dalam kelompok belajar.'],
            ['title' => 'Rapat Guru dan Orang Tua', 'category' => 'Kegiatan', 'images' => ['images/seed/tim.jpg'], 'description' => 'Koordinasi antara sekolah dan orang tua siswa.'],
            ['title' => 'Kegiatan Pramuka', 'category' => 'Kegiatan', 'images' => ['images/seed/siswa.jpg', 'images/seed/kegiatan.jpg', 'images/seed/tim.jpg'], 'description' => 'Pembinaan karakter melalui kegiatan ekstrakurikuler.'],
            ['title' => 'Suasana Pembelajaran', 'category' => 'Pembelajaran', 'images' => ['images/seed/hero.jpg'], 'description' => 'Guru mendampingi siswa dalam kegiatan belajar.'],
        ];

        foreach ($items as $item) {
            $gallery = Gallery::updateOrCreate(
                ['title' => $item['title']],
                [
                    'category' => $item['category'],
                    'image' => $item['images'][0],
                    'description' => $item['description'],
                    'is_published' => true,
                ]
            );

            if (! $gallery->images()->exists()) {
                foreach ($item['images'] as $position => $path) {
                    $gallery->images()->create([
                        'image' => $path,
                        'position' => $position + 1,
                    ]);
                }
            }
        }
    }
}
