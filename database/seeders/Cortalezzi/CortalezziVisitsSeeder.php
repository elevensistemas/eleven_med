<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziVisitsSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('visits.jsonl.gz', 500, function (array $batch) {
            DB::table('visits')->upsert(
                $batch,
                ['id'],
                [
                    'patient_id',
                    'doctor_id',
                    'is_open',
                    'motivo_consulta',
                    'diagnostico',
                    'antecedentes_oftalmologicos',
                    'tratamiento_oftalmologico',
                    'antecedentes_generales',
                    'tratamientos_generales',
                    'pio',
                    'bmc',
                    'obi',
                    'otros_examen',
                    'av_od_lejos',
                    'av_oi_lejos',
                    'av_od_cerca',
                    'av_oi_cerca',
                    'updated_at',
                    'deleted_at',
                ]
            );
        });

        $this->logInfo("CortalezziVisitsSeeder: {$count} consultas cargadas.");
    }
}
