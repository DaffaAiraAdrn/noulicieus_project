<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use RuntimeException;

class NoulicieusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('branches')->insert($this->readCsv('branches.csv'));
        DB::table('menus')->insert($this->readCsv('menus.csv'));
        DB::table('tables')->insert($this->readCsv('tables.csv'));

        foreach(array_chunk($this->readCsv('orders.csv'), 50) as $chunk) {
            DB::table('orders')->insert($chunk);
        }
    }

    private function readCsv(string $filename): array
    {
        $path = base_path("../data/clean/{$filename}");
        if(! file_exists($path)){
            throw new RuntimeException("CSV tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'r');
        $headers = fgetcsv($handle);
        $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");

        $rows = [];
        while(($data = fgetcsv($handle)) !== false){
            if ($data === [null]){
                continue;
            }
            $row = array_combine($headers, $data);
            $rows[] = array_map(fn ($v) => match($v) {
                '' => null,
                'True', 'true' => 1,
                'False', 'false' => 0,
                default => $v,
            }, $row);
        }

        fclose($handle);
        return $rows;

    }
}
