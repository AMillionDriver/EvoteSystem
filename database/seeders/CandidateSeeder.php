<?php

namespace Database\Seeders;

use App\Models\Candidate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CandidateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $candidates = [
            [
                'name' => 'Alya Putri',
                'chairman' => 'Alya Putri',
                'vice_chairman' => 'Nadia Rahma',
                'vision' => 'Mewujudkan lingkungan sekolah yang inklusif, kreatif, dan berprestasi.',
                'mission' => 'Mengembangkan kegiatan siswa yang positif dan memperkuat komunikasi antarwarga sekolah.',
            ],
            [
                'name' => 'Bima Pratama',
                'chairman' => 'Bima Pratama',
                'vice_chairman' => 'Rizky Aditya',
                'vision' => 'Membangun organisasi siswa yang aktif, disiplin, dan dekat dengan seluruh siswa.',
                'mission' => 'Mengadakan kegiatan yang bermanfaat, terbuka terhadap aspirasi, dan mendorong kerja sama.',
            ],
            [
                'name' => 'Citra Lestari',
                'chairman' => 'Citra Lestari',
                'vice_chairman' => 'Dinda Maharani',
                'vision' => 'Menjadikan sekolah tempat tumbuhnya generasi yang peduli, mandiri, dan inovatif.',
                'mission' => 'Mendukung kreativitas siswa dan membangun kebiasaan peduli lingkungan.',
            ],
            [
                'name' => 'Daffa Ramadhan',
                'chairman' => 'Daffa Ramadhan',
                'vice_chairman' => 'Fajar Maulana',
                'vision' => 'Mewujudkan siswa yang berkarakter, berprestasi, dan mampu bekerja sama.',
                'mission' => 'Menyelenggarakan program pengembangan bakat dan kegiatan sosial yang inklusif.',
            ],
            [
                'name' => 'Eka Safitri',
                'chairman' => 'Eka Safitri',
                'vice_chairman' => 'Putri Amelia',
                'vision' => 'Menciptakan suasana sekolah yang nyaman, sehat, dan mendukung prestasi.',
                'mission' => 'Mengajak siswa menjaga kebersihan, kesehatan, dan semangat belajar bersama.',
            ],
            [
                'name' => 'Farhan Akbar',
                'chairman' => 'Farhan Akbar',
                'vice_chairman' => 'Ilham Fauzi',
                'vision' => 'Membangun organisasi yang transparan, responsif, dan penuh semangat.',
                'mission' => 'Menampung aspirasi siswa dan menyampaikan perkembangan program secara terbuka.',
            ],
            [
                'name' => 'Gita Permata',
                'chairman' => 'Gita Permata',
                'vice_chairman' => 'Salsa Nabila',
                'vision' => 'Mewujudkan komunitas sekolah yang ramah, aktif, dan menghargai perbedaan.',
                'mission' => 'Memperkuat kolaborasi antarkelas dan mengadakan kegiatan yang merangkul semua siswa.',
            ],
            [
                'name' => 'Hendra Saputra',
                'chairman' => 'Hendra Saputra',
                'vice_chairman' => 'Yoga Prakoso',
                'vision' => 'Menjadikan organisasi siswa sebagai ruang belajar kepemimpinan dan tanggung jawab.',
                'mission' => 'Mendorong partisipasi siswa dalam kegiatan akademik, olahraga, dan seni.',
            ],
            [
                'name' => 'Intan Puspita',
                'chairman' => 'Intan Puspita',
                'vice_chairman' => 'Maya Anindya',
                'vision' => 'Menciptakan sekolah yang inspiratif dengan siswa yang peduli dan percaya diri.',
                'mission' => 'Mendukung karya siswa, memperluas kegiatan literasi, dan menjaga budaya saling menghormati.',
            ],
            [
                'name' => 'Joko Wirawan',
                'chairman' => 'Joko Wirawan',
                'vice_chairman' => 'Arif Setiawan',
                'vision' => 'Mewujudkan organisasi siswa yang solid, produktif, dan bermanfaat bagi sekolah.',
                'mission' => 'Menyusun program bersama siswa dan menjalankannya dengan disiplin serta gotong royong.',
            ],
        ];

        $backgroundColors = ['#DBEAFE', '#DCFCE7', '#FCE7F3', '#FEF3C7', '#EDE9FE'];
        $shirtColors = ['#2563EB', '#059669', '#DB2777', '#D97706', '#7C3AED'];
        $disk = Storage::disk('public');

        foreach ($candidates as $index => $candidate) {
            $number = $index + 1;
            $imagePath = sprintf('candidates/dummy-candidate-%02d.svg', $number);
            $backgroundColor = $backgroundColors[$index % count($backgroundColors)];
            $shirtColor = $shirtColors[$index % count($shirtColors)];
            $hairColor = $index % 2 === 0 ? '#3F2B20' : '#24212B';
            $portrait = <<<SVG
                <svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512" role="img" aria-label="Dummy candidate avatar {$number}">
                    <rect width="512" height="512" rx="48" fill="{$backgroundColor}"/>
                    <circle cx="256" cy="214" r="112" fill="{$hairColor}"/>
                    <path d="M142 214c0-77 51-126 114-126s114 49 114 126v31H142z" fill="{$hairColor}"/>
                    <ellipse cx="256" cy="230" rx="78" ry="94" fill="#D9A17D"/>
                    <path d="M178 208c10-62 47-97 100-97 38 0 68 18 86 55-32-14-61-32-78-53-22 35-58 58-108 66z" fill="{$hairColor}"/>
                    <circle cx="227" cy="229" r="6" fill="#32251F"/>
                    <circle cx="285" cy="229" r="6" fill="#32251F"/>
                    <path d="M235 267c14 12 29 12 43 0" fill="none" stroke="#8B4F46" stroke-width="7" stroke-linecap="round"/>
                    <path d="M112 512c12-110 65-165 144-165s132 55 144 165" fill="{$shirtColor}"/>
                    <path d="M212 352l44 55 44-55" fill="#FFFFFF" opacity=".85"/>
                    <text x="256" y="475" text-anchor="middle" font-family="Arial, sans-serif" font-size="30" font-weight="700" fill="#FFFFFF">{$number}</text>
                </svg>
                SVG;

            if (!$disk->put($imagePath, $portrait)) {
                throw new RuntimeException("Unable to save dummy candidate avatar: {$imagePath}");
            }
        }

        $nextSortOrder = (int) Candidate::query()->max('sort_order') + 1;

        foreach ($candidates as $index => $candidate) {
            $number = $index + 1;

            Candidate::firstOrCreate(
                ['name' => $candidate['name']],
                [
                    'image' => sprintf('candidates/dummy-candidate-%02d.svg', $number),
                    'chairman' => $candidate['chairman'],
                    'vice_chairman' => $candidate['vice_chairman'],
                    'vision' => $candidate['vision'],
                    'mission' => $candidate['mission'],
                    'sort_order' => $nextSortOrder + $index,
                ],
            );
        }
    }
}
