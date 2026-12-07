<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziCommentsSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('patient_comments.jsonl.gz', 500, function (array $batch) {
            DB::table('patient_comments')->upsert(
                $batch,
                ['id'],
                ['patient_id', 'user_id', 'body', 'updated_at']
            );
        });

        $this->logInfo("CortalezziCommentsSeeder: {$count} comentarios cargados.");
    }
}
