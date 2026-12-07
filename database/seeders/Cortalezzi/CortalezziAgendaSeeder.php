<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziAgendaSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $today = now()->format('Y-m-d');

        $schCount = $this->readDataChunks('doctor_schedules.jsonl.gz', 200, function (array $batch) {
            DB::table('doctor_schedules')->upsert(
                $batch,
                ['doctor_id', 'day_of_week'],
                ['start_time', 'end_time', 'slot_duration_minutes', 'updated_at']
            );
        });

        $cfgCount = $this->readDataChunks('doctor_configurations.jsonl.gz', 100, function (array $batch) {
            foreach ($batch as $row) {
                $doctorId = $row['doctor_id'];
                unset($row['doctor_id']);

                DB::table('doctor_configurations')->updateOrInsert(
                    ['doctor_id' => $doctorId],
                    $row
                );
            }
        });

        $blkCount = $this->readDataChunks('schedule_blocks.jsonl.gz', 500, function (array $batch) {
            DB::table('schedule_blocks')->upsert(
                $batch,
                ['id'],
                ['doctor_id', 'start_datetime', 'end_datetime', 'reason', 'updated_at']
            );
        });

        $apptCount = $this->readDataChunks('appointments.jsonl.gz', 500, function (array $batch) use ($today) {
            foreach ($batch as &$row) {
                $row['status'] = ($row['date'] < $today) ? 'completed' : 'pending';
            }
            unset($row);

            DB::table('appointments')->upsert(
                $batch,
                ['id'],
                [
                    'patient_id',
                    'doctor_id',
                    'created_by',
                    'date',
                    'time',
                    'duration_minutes',
                    'is_overbooked',
                    'reason',
                    'status',
                    'notes',
                    'updated_at',
                ]
            );
        });

        $this->logInfo("CortalezziAgendaSeeder: {$schCount} horarios, {$cfgCount} configs, {$blkCount} bloqueos y {$apptCount} turnos/sobreturnos cargados.");
    }
}
