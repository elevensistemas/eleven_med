<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ExportCortalezziData extends Command
{
    protected $signature = 'cortalezzi:export
                            {--connection=cortalezzi : Nombre de la conexión MySQL legacy}';

    protected $description = 'Exporta los datos transformados desde la base local cortalezzi hacia database/seeders/Cortalezzi/data/*.jsonl.gz para que los seeders funcionen en el servidor sin la base legacy.';

    private string $outputDir;

    public function handle(): int
    {
        $this->outputDir = database_path('seeders/Cortalezzi/data');

        if (!is_dir($this->outputDir) && !mkdir($this->outputDir, 0755, true) && !is_dir($this->outputDir)) {
            $this->error("No se pudo crear el directorio: {$this->outputDir}");
            return self::FAILURE;
        }

        $legacy = DB::connection($this->option('connection'));

        $this->info('Iniciando exportación desde la base local `cortalezzi`...');

        $validUsers = $this->exportUsers($legacy);
        $this->exportObrasSociales($legacy);
        $validPatients = $this->exportPatients($legacy, $validUsers);
        $this->exportVisits($legacy, $validPatients, $validUsers);
        $this->exportSurgeries($legacy, $validPatients, $validUsers);
        $this->exportComments($legacy, $validPatients, $validUsers);
        $this->exportStudies($legacy, $validPatients, $validUsers);
        $this->exportAgenda($legacy, $validPatients, $validUsers);
        $this->exportAssignments($legacy, $validPatients, $validUsers);

        $this->newLine();
        $this->info("Exportación completada en: {$this->outputDir}");

        return self::SUCCESS;
    }

    /**
     * @return array<int, bool>
     */
    private function exportUsers(ConnectionInterface $legacy): array
    {
        $rows = $legacy->table('users')->orderBy('id')->get();
        $now = now()->format('Y-m-d H:i:s');
        $validUsers = [];
        $usedEmails = [];

        $count = $this->writeGzJsonl('users.jsonl.gz', function ($write) use ($rows, $now, &$validUsers, &$usedEmails) {
            foreach ($rows as $row) {
                $name = $this->cleanText($row->name, 255);
                if ($name === null || $name === '.') {
                    $name = "Usuario Histórico #{$row->id}";
                }

                $email = $this->cleanText($row->email, 255) ?? "legacy_{$row->id}@cortalezzivision.local";
                $emailKey = mb_strtolower($email, 'UTF-8');
                if (isset($usedEmails[$emailKey])) {
                    $email = "legacy_{$row->id}_{$email}";
                    $emailKey = mb_strtolower($email, 'UTF-8');
                }
                $usedEmails[$emailKey] = true;

                $password = $this->cleanText($row->password);
                if ($password === null || strlen($password) < 20) {
                    $password = Hash::make(Str::random(32));
                }

                $profile = strtolower((string) $row->profile);
                $roleName = match ($profile) {
                    'admin' => 'administrador',
                    'medico' => 'médico',
                    default => 'recepcionista',
                };
                $roles = [$roleName];
                if ((int) $row->id === 108 && !in_array('recepcionista', $roles, true)) {
                    $roles[] = 'recepcionista';
                }

                $createdAt = $this->sanitizeTimestamp($row->created_at, $now);
                $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                $write([
                    'id' => (int) $row->id,
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'remember_token' => $this->cleanText($row->remember_token, 100),
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                    'roles' => $roles,
                ]);

                $validUsers[(int) $row->id] = true;
            }
        });

        $this->line(" - users.jsonl.gz: {$count} registros");
        return $validUsers;
    }

    private function exportObrasSociales(ConnectionInterface $legacy): void
    {
        $colorMap = [
            'OSDE' => '#0d6efd',
            'PODER JUDICIAL' => '#6f42c1',
            'MEDIFE' => '#fd7e14',
            'PARTICULAR' => '#198754',
        ];

        $rows = $legacy->table('obras_sociales')->where('id', '>', 0)->orderBy('id')->get();
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('obra_socials.jsonl.gz', function ($write) use ($rows, $colorMap, $now) {
            foreach ($rows as $row) {
                $name = $this->cleanText($row->nombre, 255);
                if ($name === null || strtoupper($name) === 'NO USAR') {
                    continue;
                }

                $createdAt = $this->sanitizeTimestamp($row->created_at ?? $row->creado, $now);
                $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                $write([
                    'name' => $name,
                    'color' => $colorMap[strtoupper($name)] ?? '#5e6ad2',
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
            }
        });

        $this->line(" - obra_socials.jsonl.gz: {$count} registros");
    }

    /**
     * @return array<int, bool>
     */
    private function exportPatients(ConnectionInterface $legacy, array $validUsers): array
    {
        $obrasSociales = $legacy->table('obras_sociales')->pluck('nombre', 'id')->all();
        $visitCounts = $legacy->table('pacientes_diagnosticos')
            ->selectRaw('paciente_id, COUNT(*) as cnt')
            ->groupBy('paciente_id')
            ->pluck('cnt', 'paciente_id')
            ->all();

        $allPatients = $legacy->table('pacientes')->orderBy('id')->get();

        $dniGroups = [];
        foreach ($allPatients as $p) {
            $dniKey = mb_strtolower(trim((string) $p->dni), 'UTF-8');
            $dniGroups[$dniKey][] = $p;
        }

        $primaryIdByDni = [];
        foreach ($dniGroups as $dniKey => $group) {
            if (count($group) === 1) {
                $primaryIdByDni[$dniKey] = $group[0]->id;
                continue;
            }
            usort($group, static function ($a, $b) use ($visitCounts) {
                $scoreA = ((int) $a->estado * 100000) + ((int) ($visitCounts[$a->id] ?? 0) * 10);
                $scoreB = ((int) $b->estado * 100000) + ((int) ($visitCounts[$b->id] ?? 0) * 10);
                return $scoreA !== $scoreB ? ($scoreB <=> $scoreA) : ($a->id <=> $b->id);
            });
            $primaryIdByDni[$dniKey] = $group[0]->id;
        }

        $now = now()->format('Y-m-d H:i:s');
        $validPatients = [];

        $count = $this->writeGzJsonl('patients.jsonl.gz', function ($write) use (
            $allPatients,
            $primaryIdByDni,
            $obrasSociales,
            $validUsers,
            $now,
            &$validPatients
        ) {
            foreach ($allPatients as $row) {
                $rawDni = trim((string) $row->dni);
                $dniKey = mb_strtolower($rawDni, 'UTF-8');

                if ($rawDni === '') {
                    $dni = "SIN-DNI-{$row->id}";
                } elseif (($primaryIdByDni[$dniKey] ?? $row->id) !== $row->id) {
                    $dni = "{$rawDni}-DUP-{$row->id}";
                } else {
                    $dni = $rawDni;
                }

                $obraSocialName = null;
                if (!empty($row->obra_social) && isset($obrasSociales[$row->obra_social])) {
                    $candidate = $this->cleanText($obrasSociales[$row->obra_social], 255);
                    if ($candidate !== null && strtoupper($candidate) !== 'NO USAR') {
                        $obraSocialName = $candidate;
                    }
                }

                $directorId = (!empty($row->medico_id) && isset($validUsers[(int) $row->medico_id]))
                    ? (int) $row->medico_id
                    : null;

                $createdAt = $this->sanitizeTimestamp($row->created_at ?? $row->creado, $now);
                $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                $write([
                    'id' => (int) $row->id,
                    'first_name' => $this->titleCase($row->nombre, 255),
                    'last_name' => $this->titleCase($row->apellido, 255),
                    'dni' => mb_substr($dni, 0, 255, 'UTF-8'),
                    'date_of_birth' => $this->sanitizeDate($row->fecha_nac, '1900-01-01', true),
                    'obra_social' => $obraSocialName,
                    'plan' => $this->cleanText($row->obra_social_plan, 255),
                    'affiliate_number' => $this->cleanText($row->nro_afiliado, 255),
                    'iva_condition' => $this->cleanText($row->iva, 255),
                    'prepaga' => $this->cleanText($row->prepaid, 255),
                    'email' => $this->cleanText($row->mail, 255),
                    'phone' => $this->cleanText($row->telefono, 255),
                    'address' => $this->cleanText($row->direccion, 255),
                    'code' => $this->cleanText($row->codigo, 255),
                    'profession' => $this->cleanText($row->profesion, 255),
                    'recommendation' => $this->cleanText($row->recomendacion, 255),
                    'medical_notes' => $this->cleanText($row->antecedentes),
                    'nro_siniestro' => $this->cleanText($row->siniestro, 255),
                    'director_id' => $directorId,
                    'external_file_path' => $this->cleanText($row->file_reference),
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);

                $validPatients[(int) $row->id] = true;
            }
        });

        $this->line(" - patients.jsonl.gz: {$count} registros");
        return $validPatients;
    }

    private function exportVisits(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $fallbackDoctorId = isset($validUsers[101]) ? 101 : (int) array_key_first($validUsers);
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('visits.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $validUsers,
            $fallbackDoctorId,
            $now
        ) {
            $legacy->table('pacientes_diagnosticos')->orderBy('id')->chunkById(500, function ($rows) use (
                $write,
                $validPatients,
                $validUsers,
                $fallbackDoctorId,
                $now
            ) {
                foreach ($rows as $row) {
                    if (!isset($validPatients[(int) $row->paciente_id])) {
                        continue;
                    }

                    $doctorId = isset($validUsers[(int) $row->medico_id])
                        ? (int) $row->medico_id
                        : $fallbackDoctorId;

                    $exam = $this->parseExamen($row->examen);

                    $createdAt = $this->sanitizeTimestamp($row->creado)
                        ?? $this->sanitizeTimestamp($row->created_at)
                        ?? $this->sanitizeTimestamp($row->fecha)
                        ?? $now;
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);
                    $deletedAt = ((int) $row->estado === 0) ? $updatedAt : null;

                    $write([
                        'id' => (int) $row->id,
                        'patient_id' => (int) $row->paciente_id,
                        'doctor_id' => $doctorId,
                        'is_open' => false,
                        'motivo_consulta' => $this->cleanText($row->motivo_consulta),
                        'diagnostico' => $this->cleanText($row->diagnostico),
                        'antecedentes_oftalmologicos' => $this->cleanText($row->antecedentes),
                        'tratamiento_oftalmologico' => $this->cleanText($row->tratamiento),
                        'antecedentes_generales' => $this->cleanText($row->field_6),
                        'tratamientos_generales' => $this->cleanText($row->field_5),
                        'pio' => $exam['pio'],
                        'bmc' => $exam['bmc'],
                        'obi' => $exam['obi'],
                        'otros_examen' => $exam['otros_examen'],
                        'av_od_lejos' => $exam['av_od_lejos'],
                        'av_oi_lejos' => $exam['av_oi_lejos'],
                        'av_od_cerca' => $exam['av_od_cerca'],
                        'av_oi_cerca' => $exam['av_oi_cerca'],
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                        'deleted_at' => $deletedAt,
                    ]);
                }
            });
        });

        $this->line(" - visits.jsonl.gz: {$count} registros");
    }

    private function exportSurgeries(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('patient_surgeries.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $validUsers,
            $now
        ) {
            $legacy->table('surgeries')->where('status', 1)->orderBy('id')->chunkById(500, function ($rows) use (
                $write,
                $validPatients,
                $validUsers,
                $now
            ) {
                foreach ($rows as $row) {
                    if (!isset($validPatients[(int) $row->patient_id])) {
                        continue;
                    }

                    $dateOd = $this->sanitizeDate($row->date_od);
                    $dateOi = $this->sanitizeDate($row->date_oi);
                    $descOd = $this->cleanText($row->description);
                    $descOi = $this->cleanText($row->description_oi);

                    $createdBy = (!empty($row->last_user) && isset($validUsers[(int) $row->last_user]))
                        ? (int) $row->last_user
                        : null;

                    $createdAt = $this->sanitizeTimestamp($row->created_at, $now);
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                    $emitted = false;

                    if ($dateOd !== null) {
                        $write([
                            'id' => ((int) $row->id * 2) - 1,
                            'patient_id' => (int) $row->patient_id,
                            'eye' => 'OD',
                            'surgery_date' => $dateOd,
                            'notes' => $descOd,
                            'created_by' => $createdBy,
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                        $emitted = true;
                    }

                    if ($dateOi !== null) {
                        $oiNotes = $descOi ?? ($dateOd === null ? $descOd : null);
                        $write([
                            'id' => (int) $row->id * 2,
                            'patient_id' => (int) $row->patient_id,
                            'eye' => 'OI',
                            'surgery_date' => $dateOi,
                            'notes' => $oiNotes,
                            'created_by' => $createdBy,
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                        $emitted = true;
                    }

                    if (!$emitted && ($descOd !== null || $descOi !== null)) {
                        $combined = trim(implode(' | ', array_filter([$descOd, $descOi])));
                        $write([
                            'id' => ((int) $row->id * 2) - 1,
                            'patient_id' => (int) $row->patient_id,
                            'eye' => $this->inferEye($combined),
                            'surgery_date' => $this->sanitizeDate($row->created_at, date('Y-m-d')),
                            'notes' => $combined,
                            'created_by' => $createdBy,
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                    }
                }
            });
        });

        $this->line(" - patient_surgeries.jsonl.gz: {$count} registros");
    }

    private function exportComments(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('patient_comments.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $validUsers,
            $now
        ) {
            $legacy->table('patient_comments')->where('status', 1)->orderBy('id')->chunkById(500, function ($rows) use (
                $write,
                $validPatients,
                $validUsers,
                $now
            ) {
                foreach ($rows as $row) {
                    if (!isset($validPatients[(int) $row->patient_id])) {
                        continue;
                    }

                    $body = $this->htmlToPlainText($row->comment);
                    if ($body === null) {
                        continue;
                    }

                    $userId = (!empty($row->user_id) && isset($validUsers[(int) $row->user_id]))
                        ? (int) $row->user_id
                        : null;

                    $createdAt = $this->sanitizeTimestamp($row->created_at, $now);
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                    $write([
                        'id' => (int) $row->id,
                        'patient_id' => (int) $row->patient_id,
                        'user_id' => $userId,
                        'body' => $body,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]);
                }
            });
        });

        $this->line(" - patient_comments.jsonl.gz: {$count} registros");
    }

    private function exportStudies(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $defaultUploaderId = isset($validUsers[101]) ? 101 : (int) array_key_first($validUsers);
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('patient_studies.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $defaultUploaderId,
            $now
        ) {
            $legacy->table('pacientes_estudios')->where('estado', 1)->orderBy('id')->chunkById(500, function ($rows) use (
                $write,
                $validPatients,
                $defaultUploaderId,
                $now
            ) {
                foreach ($rows as $row) {
                    if (!isset($validPatients[(int) $row->paciente_id])) {
                        continue;
                    }

                    $filename = $this->cleanText($row->archivo, 220);
                    if ($filename === null) {
                        continue;
                    }

                    $originalName = preg_replace('/^[0-9a-f]{13}_+/i', '', $filename);
                    $originalName = $this->cleanText($originalName, 255) ?? $filename;

                    $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
                    $fileType = $ext !== '' ? mb_substr($ext, 0, 50, 'UTF-8') : 'bin';

                    $studyType = $this->cleanText($row->nombre, 255);
                    if ($studyType !== null) {
                        $studyType = mb_strtoupper($studyType, 'UTF-8');
                    }

                    $createdAt = $this->sanitizeTimestamp($row->created_at ?? $row->creado, $now);
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                    $write([
                        'id' => (int) $row->id,
                        'patient_id' => (int) $row->paciente_id,
                        'file_path' => mb_substr("legacy_studies/{$filename}", 0, 255, 'UTF-8'),
                        'file_type' => $fileType,
                        'original_name' => $originalName,
                        'study_type' => $studyType,
                        'notes' => null,
                        'uploaded_by' => $defaultUploaderId,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]);
                }
            });
        });

        $this->line(" - patient_studies.jsonl.gz: {$count} registros");
    }

    private function exportAgenda(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $fallbackDoctorId = isset($validUsers[101]) ? 101 : (int) array_key_first($validUsers);
        $now = now();
        $nowStr = $now->format('Y-m-d H:i:s');
        $todayStr = $now->format('Y-m-d 00:00:00');

        $ownerToDoctor = [];
        foreach ($legacy->table('schedule_owners')->get() as $owner) {
            if (isset($validUsers[(int) $owner->reference])) {
                $ownerToDoctor[$owner->id] = (int) $owner->reference;
            }
        }

        $scheduleTypes = $legacy->table('schedule_types')->pluck('description', 'id')->all();

        // 1. Doctor Schedules & Configurations
        $schedulerRows = $legacy->table('user_schedulers')
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('validity_to')->orWhere('validity_to', '>=', $todayStr);
            })
            ->orderBy('validity_date')
            ->get();

        $dayColumnMap = [
            'on_sunday' => 0,
            'on_monday' => 1,
            'on_tuesday' => 2,
            'on_wednesday' => 3,
            'on_thursday' => 4,
            'on_friday' => 5,
            'on_saturday' => 6,
        ];

        $schedulesByDoctorDay = [];
        $doctorDayDurations = [];

        foreach ($schedulerRows as $row) {
            $doctorId = $ownerToDoctor[$row->user_id] ?? null;
            if ($doctorId === null) {
                continue;
            }

            $startHour = max(0, min(23, (int) $row->starts_at));
            $endHour = max($startHour + 1, min(23, (int) $row->ends_at));
            $fraction = (int) ($row->fraction ?: 20);
            $createdAt = $this->sanitizeTimestamp($row->created_at, $nowStr);
            $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

            foreach ($dayColumnMap as $col => $dayOfWeek) {
                if ((int) $row->{$col} === 1) {
                    $schedulesByDoctorDay[$doctorId][$dayOfWeek] = [
                        'doctor_id' => $doctorId,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => sprintf('%02d:00:00', $startHour),
                        'end_time' => sprintf('%02d:00:00', $endHour),
                        'slot_duration_minutes' => $fraction,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ];
                    $doctorDayDurations[$doctorId][$dayOfWeek] = $fraction;
                }
            }
        }

        $schCount = $this->writeGzJsonl('doctor_schedules.jsonl.gz', function ($write) use ($schedulesByDoctorDay) {
            foreach ($schedulesByDoctorDay as $daysMap) {
                ksort($daysMap);
                foreach ($daysMap as $sch) {
                    $write($sch);
                }
            }
        });
        $this->line(" - doctor_schedules.jsonl.gz: {$schCount} registros");

        $cfgCount = $this->writeGzJsonl('doctor_configurations.jsonl.gz', function ($write) use ($schedulesByDoctorDay, $nowStr) {
            foreach ($schedulesByDoctorDay as $doctorId => $daysMap) {
                ksort($daysMap);
                $workingDays = array_map(static fn ($d) => (string) $d, array_keys($daysMap));
                $uniqueShifts = [];
                $durations = [];

                foreach ($daysMap as $sch) {
                    $shiftKey = $sch['start_time'] . '|' . $sch['end_time'];
                    $uniqueShifts[$shiftKey] = [
                        'start' => substr($sch['start_time'], 0, 5),
                        'end' => substr($sch['end_time'], 0, 5),
                    ];
                    $durations[] = $sch['slot_duration_minutes'];
                }

                usort($uniqueShifts, static fn ($a, $b) => strcmp($a['start'], $b['start']));
                $shift1 = $uniqueShifts[0] ?? ['start' => '09:00', 'end' => '18:00'];
                $shift2 = $uniqueShifts[1] ?? null;

                $durationCounts = array_count_values($durations);
                arsort($durationCounts);
                $primaryDuration = (int) array_key_first($durationCounts);

                $write([
                    'doctor_id' => $doctorId,
                    'working_days' => json_encode($workingDays),
                    'shift_1_start' => $shift1['start'] . ':00',
                    'shift_1_end' => $shift1['end'] . ':00',
                    'shift_2_start' => $shift2 ? $shift2['start'] . ':00' : null,
                    'shift_2_end' => $shift2 ? $shift2['end'] . ':00' : null,
                    'appointment_duration' => $primaryDuration,
                    'created_at' => $nowStr,
                    'updated_at' => $nowStr,
                ]);
            }
        });
        $this->line(" - doctor_configurations.jsonl.gz: {$cfgCount} registros");

        // 2. Schedule Blocks
        $blkCount = $this->writeGzJsonl('schedule_blocks.jsonl.gz', function ($write) use (
            $legacy,
            $ownerToDoctor,
            $doctorDayDurations,
            $fallbackDoctorId,
            $nowStr
        ) {
            $legacy->table('schedules')->whereIn('status', [2, 3])->orderBy('id')->chunkById(500, function ($rows) use (
                $write,
                $ownerToDoctor,
                $doctorDayDurations,
                $fallbackDoctorId,
                $nowStr
            ) {
                foreach ($rows as $row) {
                    $date = $this->sanitizeDate($row->appointment_date);
                    if ($date === null) {
                        continue;
                    }

                    $doctorId = $ownerToDoctor[$row->user_id] ?? $fallbackDoctorId;
                    $createdAt = $this->sanitizeTimestamp($row->created_at, $nowStr);
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                    if ((int) $row->status === 3) {
                        $startDatetime = "{$date} 00:00:00";
                        $endDatetime = "{$date} 23:59:59";
                        $reason = $this->cleanText($row->comments, 255) ?? 'DIA SUSPENDIDO';
                    } else {
                        $hour = max(0, min(23, (int) $row->hour));
                        $minute = max(0, min(59, (int) $row->fraction));
                        $startCarbon = Carbon::parse(sprintf('%s %02d:%02d:00', $date, $hour, $minute));
                        $duration = $doctorDayDurations[$doctorId][$startCarbon->dayOfWeek] ?? 20;

                        $startDatetime = $startCarbon->format('Y-m-d H:i:s');
                        $endDatetime = $startCarbon->copy()->addMinutes($duration)->format('Y-m-d H:i:s');
                        $reason = $this->cleanText($row->comments, 255) ?? 'HORARIO SUSPENDIDO';
                    }

                    $write([
                        'id' => (int) $row->id,
                        'doctor_id' => $doctorId,
                        'start_datetime' => $startDatetime,
                        'end_datetime' => $endDatetime,
                        'reason' => $reason,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]);
                }
            });
        });
        $this->line(" - schedule_blocks.jsonl.gz: {$blkCount} registros");

        // 3. Appointments (regular + overbooked)
        $apptCount = $this->writeGzJsonl('appointments.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $validUsers,
            $ownerToDoctor,
            $scheduleTypes,
            $doctorDayDurations,
            $fallbackDoctorId,
            $nowStr
        ) {
            // Regular appointments
            $legacy->table('schedules')
                ->where('status', 1)
                ->whereNotNull('patient_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use (
                    $write,
                    $validPatients,
                    $validUsers,
                    $ownerToDoctor,
                    $scheduleTypes,
                    $doctorDayDurations,
                    $fallbackDoctorId,
                    $nowStr
                ) {
                    foreach ($rows as $row) {
                        if (!isset($validPatients[(int) $row->patient_id])) {
                            continue;
                        }
                        $date = $this->sanitizeDate($row->appointment_date);
                        if ($date === null) {
                            continue;
                        }

                        $doctorId = $ownerToDoctor[$row->user_id] ?? $fallbackDoctorId;
                        $createdBy = (!empty($row->created_by) && isset($validUsers[(int) $row->created_by]))
                            ? (int) $row->created_by
                            : null;

                        $hour = max(0, min(23, (int) $row->hour));
                        $minute = max(0, min(59, (int) $row->fraction));
                        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
                        $duration = $doctorDayDurations[$doctorId][$dayOfWeek] ?? 20;

                        $createdAt = $this->sanitizeTimestamp($row->created_at, $nowStr);
                        $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                        $write([
                            'id' => (int) $row->id,
                            'patient_id' => (int) $row->patient_id,
                            'doctor_id' => $doctorId,
                            'created_by' => $createdBy,
                            'date' => $date,
                            'time' => sprintf('%02d:%02d:00', $hour, $minute),
                            'duration_minutes' => $duration,
                            'is_overbooked' => false,
                            'reason' => $this->resolveReason($row->type_id, $scheduleTypes),
                            'notes' => $this->buildAppointmentNotes($row->comments, $row->authoriz_num),
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                    }
                });

            // Overbooked appointments (sobreturnos)
            $legacy->table('schedule_extras')
                ->whereNotNull('patient_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use (
                    $write,
                    $validPatients,
                    $validUsers,
                    $ownerToDoctor,
                    $scheduleTypes,
                    $doctorDayDurations,
                    $fallbackDoctorId,
                    $nowStr
                ) {
                    foreach ($rows as $row) {
                        if (!isset($validPatients[(int) $row->patient_id])) {
                            continue;
                        }
                        $date = $this->sanitizeDate($row->appointment_date);
                        if ($date === null) {
                            continue;
                        }

                        $doctorId = $ownerToDoctor[$row->user_id] ?? $fallbackDoctorId;
                        $createdBy = (!empty($row->last_user) && isset($validUsers[(int) $row->last_user]))
                            ? (int) $row->last_user
                            : null;

                        $hour = max(0, min(23, (int) $row->hour));
                        $minute = max(0, min(59, (int) $row->fraction));
                        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
                        $duration = $doctorDayDurations[$doctorId][$dayOfWeek] ?? 20;

                        $createdAt = $this->sanitizeTimestamp($row->created_at, $nowStr);
                        $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                        $write([
                            'id' => 100000 + (int) $row->id,
                            'patient_id' => (int) $row->patient_id,
                            'doctor_id' => $doctorId,
                            'created_by' => $createdBy,
                            'date' => $date,
                            'time' => sprintf('%02d:%02d:00', $hour, $minute),
                            'duration_minutes' => $duration,
                            'is_overbooked' => true,
                            'reason' => $this->resolveReason($row->type_id, $scheduleTypes),
                            'notes' => 'Sobreturno migrado del sistema anterior',
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                    }
                });
        });
        $this->line(" - appointments.jsonl.gz: {$apptCount} registros");
    }

    private function exportAssignments(ConnectionInterface $legacy, array $validPatients, array $validUsers): void
    {
        $stateMap = [
            1 => 'En Espera',
            2 => 'Dilatación',
            3 => 'Atención Médica',
            4 => 'Terminado',
            5 => 'Ingreso (espera)',
        ];

        $today = now()->format('Y-m-d');
        $now = now()->format('Y-m-d H:i:s');

        $count = $this->writeGzJsonl('patient_assignments.jsonl.gz', function ($write) use (
            $legacy,
            $validPatients,
            $validUsers,
            $stateMap,
            $today,
            $now
        ) {
            $legacy->table('patient_queues')->orderBy('id')->chunkById(1000, function ($rows) use (
                $write,
                $validPatients,
                $validUsers,
                $stateMap,
                $today,
                $now
            ) {
                foreach ($rows as $row) {
                    if (!isset($validPatients[(int) $row->patient_id])) {
                        continue;
                    }

                    $doctorId = (!empty($row->user_id) && isset($validUsers[(int) $row->user_id]))
                        ? (int) $row->user_id
                        : null;

                    $eventType = $stateMap[(int) $row->state_id] ?? 'Ingreso (espera)';
                    $dateQueue = $this->sanitizeDate($row->date_queue, $today);
                    $sessionId = $this->deterministicUuid("cortalezzi-queue-{$row->patient_id}-{$dateQueue}");

                    $createdAt = $this->sanitizeTimestamp($row->created_at)
                        ?? $this->sanitizeTimestamp($row->date_start)
                        ?? $this->sanitizeTimestamp("{$dateQueue} 00:00:00", $now);

                    $startedAt = $this->sanitizeTimestamp($row->date_start) ?? $createdAt;
                    $updatedAt = $this->sanitizeTimestamp($row->updated_at, $createdAt);

                    $isCompleted = ((int) $row->finished === 1)
                        || ($row->date_end !== null)
                        || ($dateQueue < $today);

                    $status = $isCompleted ? 'completed' : 'in_progress';
                    $endedAt = $this->sanitizeTimestamp($row->date_end);
                    if ($isCompleted && $endedAt === null) {
                        $endedAt = $updatedAt ?? $startedAt;
                    }

                    $write([
                        'id' => (int) $row->id,
                        'session_id' => $sessionId,
                        'patient_id' => (int) $row->patient_id,
                        'doctor_id' => $doctorId,
                        'event_type' => $eventType,
                        'status' => $status,
                        'notes' => $this->cleanText($row->comments),
                        'started_at' => $startedAt,
                        'ended_at' => $endedAt,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]);
                }
            });
        });

        $this->line(" - patient_assignments.jsonl.gz: {$count} registros");
    }

    private function writeGzJsonl(string $filename, callable $producer): int
    {
        $path = $this->outputDir . DIRECTORY_SEPARATOR . $filename;
        $gz = gzopen($path, 'wb9');
        if ($gz === false) {
            throw new \RuntimeException("No se pudo abrir para escritura: {$path}");
        }

        $count = 0;
        $writer = static function (array $record) use ($gz, &$count): void {
            gzwrite($gz, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
            $count++;
        };

        try {
            $producer($writer);
        } finally {
            gzclose($gz);
        }

        return $count;
    }

    private function cleanText(?string $value, ?int $maxLength = null): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if ($maxLength !== null && mb_strlen($value, 'UTF-8') > $maxLength) {
            $value = mb_substr($value, 0, $maxLength, 'UTF-8');
        }
        return $value;
    }

    private function titleCase(?string $value, ?int $maxLength = 255): string
    {
        $clean = $this->cleanText($value, $maxLength);
        return $clean === null ? '' : mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    private function sanitizeDate(?string $value, ?string $fallback = null, bool $fixTwoDigitYear = false): ?string
    {
        if ($value === null) {
            return $fallback;
        }
        $value = trim($value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return $fallback;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($fixTwoDigitYear && $year > 0 && $year < 100) {
                $year += 1900;
            }
            if ($year >= 1900 && $year <= 2100 && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        try {
            $parsed = Carbon::parse($value);
            if ($parsed->year >= 1900 && $parsed->year <= 2100) {
                return $parsed->format('Y-m-d');
            }
        } catch (\Throwable) {
        }
        return $fallback;
    }

    private function sanitizeTimestamp(?string $value, ?string $fallback = null): ?string
    {
        if ($value === null) {
            return $fallback;
        }
        $value = trim($value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return $fallback;
        }
        try {
            $parsed = Carbon::parse($value);
            if ($parsed->year >= 1971 && $parsed->year <= 2037) {
                return $parsed->format('Y-m-d H:i:s');
            }
        } catch (\Throwable) {
        }
        return $fallback;
    }

    private function parseExamen(?string $raw): array
    {
        $result = [
            'av_od_cerca' => null,
            'av_oi_cerca' => null,
            'pio' => null,
            'bmc' => null,
            'obi' => null,
            'av_od_lejos' => null,
            'av_oi_lejos' => null,
            'otros_examen' => null,
        ];
        if ($raw === null || trim($raw) === '') {
            return $result;
        }
        if (!str_contains($raw, '---')) {
            $result['otros_examen'] = $this->cleanText($raw, 255);
            return $result;
        }
        $parts = explode('---', $raw);
        $result['av_od_cerca'] = $this->cleanText($parts[0] ?? null, 255);
        $result['av_oi_cerca'] = $this->cleanText($parts[1] ?? null, 255);
        $result['pio'] = $this->cleanText($parts[2] ?? null, 255);
        $result['bmc'] = $this->cleanText($parts[3] ?? null, 255);
        $result['obi'] = $this->cleanText($parts[4] ?? null, 255);
        $result['av_od_lejos'] = $this->cleanText($parts[5] ?? null, 255);
        $result['av_oi_lejos'] = $this->cleanText($parts[6] ?? null, 255);
        $result['otros_examen'] = $this->cleanText($parts[7] ?? null, 255);
        return $result;
    }

    private function inferEye(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        if (preg_match('/\b(ao|bilat|bilateral|ambos)\b/u', $lower)) {
            return 'Bilateral';
        }
        $hasOd = (bool) preg_match('/\bod\b/u', $lower);
        $hasOi = (bool) preg_match('/\boi\b/u', $lower);
        if ($hasOd && $hasOi) {
            return 'Bilateral';
        }
        if ($hasOd) {
            return 'OD';
        }
        if ($hasOi) {
            return 'OI';
        }
        return 'Anexos/Otro';
    }

    private function htmlToPlainText(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\/(p|div|li|tr|h[1-6])>/i', "\n", $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xC2\xA0", "\r\n", "\r"], [' ', "\n", "\n"], $text);
        $lines = array_map(static fn (string $line) => trim($line), explode("\n", $text));
        $text = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
        return $text === '' ? null : $text;
    }

    private function resolveReason(?string $typeId, array $scheduleTypes): string
    {
        $code = $this->cleanText($typeId);
        if ($code === null) {
            return 'Turno';
        }
        if (isset($scheduleTypes[$code])) {
            return $this->cleanText($scheduleTypes[$code], 255) ?? 'Turno';
        }
        return mb_substr("Turno ({$code})", 0, 255, 'UTF-8');
    }

    private function buildAppointmentNotes(?string $comments, ?string $authorizNum): ?string
    {
        $parts = [];
        $cleanComment = $this->cleanText($comments);
        if ($cleanComment !== null) {
            $parts[] = $cleanComment;
        }
        $cleanAuth = $this->cleanText($authorizNum);
        if ($cleanAuth !== null && $cleanAuth !== '0') {
            $parts[] = "Autorización: {$cleanAuth}";
        }
        return empty($parts) ? null : implode(' | ', $parts);
    }

    private function deterministicUuid(string $seed): string
    {
        $hash = md5($seed);
        return sprintf(
            '%s-%s-4%s-a%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            substr($hash, 17, 3),
            substr($hash, 20, 12)
        );
    }
}

