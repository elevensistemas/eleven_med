<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziStudiesSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('patient_studies.jsonl.gz', 500, function (array $batch) {
            DB::table('patient_studies')->upsert(
                $batch,
                ['id'],
                [
                    'patient_id',
                    'file_path',
                    'file_type',
                    'original_name',
                    'study_type',
                    'uploaded_by',
                    'updated_at',
                ]
            );
        });

        $this->logInfo("CortalezziStudiesSeeder: {$count} estudios cargados.");
    }
}
