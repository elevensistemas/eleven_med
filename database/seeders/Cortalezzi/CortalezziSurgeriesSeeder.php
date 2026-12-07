<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziSurgeriesSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('patient_surgeries.jsonl.gz', 500, function (array $batch) {
            DB::table('patient_surgeries')->upsert(
                $batch,
                ['id'],
                ['patient_id', 'eye', 'surgery_date', 'notes', 'created_by', 'updated_at']
            );
        });

        $this->logInfo("CortalezziSurgeriesSeeder: {$count} registros quirúrgicos cargados.");
    }
}
