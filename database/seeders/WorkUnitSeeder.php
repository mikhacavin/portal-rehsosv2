<?php

namespace Database\Seeders;

use App\Models\WorkUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['690558', 'DIREKTORAT JENDERAL REHABILITASI SOSIAL', 'Ditjen Rehabilitasi Sosial', 'pusat'],
            ['690559', 'SENTRA TERPADU "INTEN SUWENO" DI BOGOR', 'ST Inten Suweno', 'sentra_terpadu'],
            ['690560', 'SENTRA TERPADU "PANGUDI LUHUR" DI BEKASI', 'ST Pangudi Luhur', 'sentra_terpadu'],
            ['690561', 'SENTRA "PANGURANGI" DI TAKALAR', 'Sentra Pangurangi', 'sentra'],
            ['690562', 'SENTRA "MEOHAI" DI KENDARI', 'Sentra Meohai', 'sentra'],
            ['690563', 'SENTRA "HANDAYANI" DI JAKARTA', 'Sentra Handayani', 'sentra'],
            ['690564', 'SENTRA "MULYA JAYA" DI JAKARTA', 'Sentra Mulya Jaya', 'sentra'],
            ['690565', 'SENTRA "EFATA" DI KUPANG', 'Sentra Efata', 'sentra'],
            ['690566', 'SENTRA "PHALA MARTHA" DI SUKABUMI', 'Sentra Phala Martha', 'sentra'],
            ['690567', 'SENTRA "WIRAJAYA" DI MAKASSAR', 'Sentra Wirajaya', 'sentra'],
            ['690568', 'SENTRA "DARUSSA\'ADAH" DI ACEH BESAR', "Sentra Darussa'adah", 'sentra'],
            ['690569', 'SENTRA TERPADU "PROF. DR. SOEHARSO" DI SURAKARTA', 'ST Prof. Dr. Soeharso', 'sentra_terpadu'],
            ['690570', 'SENTRA TERPADU "KARTINI" DI TEMANGGUNG', 'ST Kartini', 'sentra_terpadu'],
            ['690571', 'SENTRA "GAU MABAJI" DI GOWA', 'Sentra Gau Mabaji', 'sentra'],
            ['690572', 'SENTRA "ANTASENA" DI MAGELANG', 'Sentra Antasena', 'sentra'],
            ['690573', 'SENTRA "ALYATAMA" DI JAMBI', 'Sentra Alyatama', 'sentra'],
            ['690574', 'SENTRA "WASANA BAHAGIA" DI TERNATE', 'Sentra Wasana Bahagia', 'sentra'],
            ['690575', 'SENTRA "ABIYOSO" DI CIMAHI', 'Sentra Abiyoso', 'sentra'],
            ['690576', 'SENTRA "WYATA GUNA" DI BANDUNG', 'Sentra Wyata Guna', 'sentra'],
            ['690577', 'SENTRA "BUDI PERKASA" DI PALEMBANG', 'Sentra Budi Perkasa', 'sentra'],
            ['690578', 'SENTRA "MAHATMIYA" DI TABANAN', 'Sentra Mahatmiya', 'sentra'],
            ['690579', 'SENTRA "ABISEKA" DI PEKANBARU', 'Sentra Abiseka', 'sentra'],
            ['690580', 'SENTRA "TUMOU TOU" DI MANADO', 'Sentra Tumou Tou', 'sentra'],
            ['690581', 'SENTRA "INSYAF" DI MEDAN', 'Sentra Insyaf', 'sentra'],
            ['690582', 'SENTRA "GALIH PAKUAN" DI BOGOR', 'Sentra Galih Pakuan', 'sentra'],
            ['690583', 'SENTRA "PARAMITA" DI MATARAM', 'Sentra Paramita', 'sentra'],
            ['690584', 'SENTRA "BUDI LUHUR" DI BANJARBARU', 'Sentra Budi Luhur', 'sentra'],
            ['690585', 'SENTRA "NIPOTOWE" DI PALU', 'Sentra Nipotowe', 'sentra'],
            ['690586', 'SENTRA "DHARMA GUNA" DI BENGKULU', 'Sentra Dharma Guna', 'sentra'],
            ['690587', 'SENTRA "MARGO LARAS" DI PATI', 'Sentra Margo Laras', 'sentra'],
            ['690588', 'SENTRA "SATRIA" DI BATURRADEN', 'Sentra Satria', 'sentra'],
            ['690589', 'SENTRA "BAHAGIA" DI MEDAN', 'Sentra Bahagia', 'sentra'],
        ];

        DB::transaction(function () use ($units) {
            foreach ($units as [$code, $name, $shortName, $type]) {
                WorkUnit::firstOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'short_name' => $shortName,
                        'type' => $type,
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}