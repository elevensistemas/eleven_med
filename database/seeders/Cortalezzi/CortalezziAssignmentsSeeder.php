<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziAssignmentsSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('patient_assignments.jsonl.gz', 1000, function (array $batch) {
            DB::table('patient_assignments')->upsert(
                $batch,
                ['id'],
                [
                    'session_id',
                    'patient_id',
                    'doctor_id',
                    'event_type',
                    'status',
                    'notes',
                    'started_at',
                    'ended_at',
                    'updated_at',
                ]
            );
        });

        $this->logInfo("CortalezziAssignmentsSeeder: {$count} asignaciones/sala de espera cargadas.");
    }
}
