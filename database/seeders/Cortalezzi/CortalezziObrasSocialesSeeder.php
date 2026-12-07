<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziObrasSocialesSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('obra_socials.jsonl.gz', 100, function (array $batch) {
            DB::table('obra_socials')->upsert(
                $batch,
                ['name'],
                ['color', 'updated_at']
            );
        });

        $this->logInfo("CortalezziObrasSocialesSeeder: {$count} obras sociales cargadas.");
    }
}
