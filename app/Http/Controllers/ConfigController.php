<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Patient;
use Carbon\Carbon;

class ConfigController extends Controller
{
    /**
     * Muestra el panel maestro de configuración del sistema.
     */
    public function index()
    {
        $obrasSociales = \App\Models\ObraSocial::orderBy('name')->get();

        // Cargar Memorias de IA
        $aiMemories = [];
        $memoryDir = storage_path('app/ai_memory');
        if (file_exists($memoryDir)) {
            $files = \Illuminate\Support\Facades\File::files($memoryDir);
            foreach ($files as $file) {
                if (preg_match('/^(\d+)_memory\.txt$/', $file->getFilename(), $matches)) {
                    $userId = $matches[1];
                    $user = \App\Models\User::find($userId);
                    if ($user) {
                        $chatContent = [];
                        $chatPath = storage_path('app/ai_chats/' . $userId . '_chat.json');
                        if (file_exists($chatPath)) {
                            $chatContent = json_decode(file_get_contents($chatPath), true) ?? [];
                        }

                        $aiMemories[] = [
                            'user' => $user,
                            'content' => file_get_contents($file->getPathname()),
                            'chat_history' => array_reverse($chatContent),
                            'size' => round($file->getSize() / 1024, 2) . ' KB',
                            'last_modified' => Carbon::createFromTimestamp($file->getMTime())->format('d/m/Y H:i')
                        ];
                    }
                }
            }
        }

        // Cargar chats de usuarios que quizás NO tengan memoria RAG pero sí tengan chats
        $chatDir = storage_path('app/ai_chats');
        if (file_exists($chatDir)) {
            $files = \Illuminate\Support\Facades\File::files($chatDir);
            foreach ($files as $file) {
                if (preg_match('/^(\d+)_chat\.json$/', $file->getFilename(), $matches)) {
                    $userId = $matches[1];
                    if (!collect($aiMemories)->contains(fn($m) => $m['user']->id == $userId)) {
                        $user = \App\Models\User::find($userId);
                        if ($user) {
                            $aiMemories[] = [
                                'user' => $user,
                                'content' => 'Ninguna regla o preferencia personal guardada todavía.',
                                'chat_history' => array_reverse(json_decode(file_get_contents($file->getPathname()), true) ?? []),
                                'size' => round($file->getSize() / 1024, 2) . ' KB',
                                'last_modified' => Carbon::createFromTimestamp($file->getMTime())->format('d/m/Y H:i')
                            ];
                        }
                    }
                }
            }
        }

        $systemSettings = Patient::getSystemSettings();
        $nextPatientNumber = Patient::nextCorrelativeNumber();

        // Detectar fichas ficticias de prueba (Pirulo, Rompebolas o numeradas >= 3000 de test inicial)
        $testPatientsCount = $this->getTestPatientsQuery()->count();

        return view('config.index', compact('obrasSociales', 'aiMemories', 'systemSettings', 'nextPatientNumber', 'testPatientsCount'));
    }

    /**
     * Identifica únicamente fichas ficticias creadas durante pruebas iniciales (ej. Juan Pirulo, María Rompebolas).
     */
    protected function getTestPatientsQuery()
    {
        return Patient::where(function ($q) {
            $q->whereIn('dni', ['34235490', '98989898'])
              ->orWhere('last_name', 'like', '%Rompebolas%')
              ->orWhere('last_name', 'like', '%Pirulo%');
        });
    }

    /**
     * Elimina de forma segura las fichas ficticias de prueba antes o después de integrar la base real del Viejo Eleven.
     */
    public function purgeTestPatients()
    {
        if (!auth()->user() || !auth()->user()->hasRole('administrador')) {
            abort(403, 'Solo los Administradores pueden limpiar los datos de prueba.');
        }

        $testPatients = $this->getTestPatientsQuery()->get();
        $count = $testPatients->count();
        foreach ($testPatients as $tp) {
            \App\Models\Visit::where('patient_id', $tp->id)->delete();
            \App\Models\PatientSurgery::where('patient_id', $tp->id)->delete();
            \App\Models\PatientStudy::where('patient_id', $tp->id)->delete();
            \App\Models\Appointment::where('patient_id', $tp->id)->delete();
            \App\Models\PatientAssignment::where('patient_id', $tp->id)->delete();
            $tp->delete();
        }

        return back()->with('success', $count > 0
            ? "Se eliminaron {$count} fichas ficticias de prueba (Pirulo / Rompebolas) con sus consultas de ejemplo, conservando intactos los pacientes reales."
            : "No quedan fichas ficticias de prueba para borrar."
        );
    }

    /**
     * Limpia la memoria de un bot específico.
     */
    public function clearAiMemory(\App\Models\User $user)
    {
        $memoryFilePath = storage_path('app/ai_memory/' . $user->id . '_memory.txt');
        $chatFilePath = storage_path('app/ai_chats/' . $user->id . '_chat.json');

        if (file_exists($memoryFilePath)) {
            unlink($memoryFilePath);
        }
        if (file_exists($chatFilePath)) {
            unlink($chatFilePath);
        }

        return back()->with('success', 'Memoria y Chat IA vaciados para el usuario: ' . $user->name);
    }

    /**
     * Limpia bytes inválidos UTF-8 y caracteres de control prohibidos en XML 1.0 / Excel.
     */
    protected function sanitizeExcelString(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $str = (string)$value;
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $str);
            if ($converted !== false) {
                $str = $converted;
            }
        }
        $str = str_replace(["\r\n", "\r"], "\n", $str);
        // Strip all characters outside XML 1.0 legal Unicode ranges
        $str = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $str) ?? '';
        // Excel max cell text length is 32,767 characters
        if (mb_strlen($str, 'UTF-8') > 32700) {
            $str = mb_substr($str, 0, 32700, 'UTF-8') . '...';
        }
        return trim($str);
    }

    /**
     * Convierte una instancia Carbon a número de serie nativo de Excel (epoch 1899-12-30).
     */
    protected function toExcelSerialDate($dateValue, bool $includeTime = false): ?float
    {
        if (empty($dateValue)) {
            return null;
        }
        try {
            $dt = $dateValue instanceof Carbon ? $dateValue : Carbon::parse($dateValue);
            $year = (int)$dt->format('Y');
            if ($year < 1901 || $year > 2100) {
                return null;
            }
            $h = $includeTime ? (int)$dt->format('H') : 0;
            $i = $includeTime ? (int)$dt->format('i') : 0;
            $s = $includeTime ? (int)$dt->format('s') : 0;
            $utcTs = gmmktime($h, $i, $s, (int)$dt->format('n'), (int)$dt->format('j'), $year);
            return round(($utcTs / 86400.0) + 25569.0, 8);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Exporta la base consolidada de pacientes a CSV compatible con Excel (Windows y Mac) con TODOS los datos clínicos.
     */
    public function exportPatientsToExcel()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $headers = [
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Pacientes_Historia_Completa_' . date('Ymd_His') . '.csv"',
            'Expires'             => '0',
            'Pragma'              => 'no-cache'
        ];

        $patients = Patient::with(['visits.doctor', 'surgeries.doctor', 'studies'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $callback = function () use ($patients) {
            $file = fopen('php://output', 'w');

            // BOM UTF-8 para lectura directa en Excel (Windows y Mac)
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Nro Paciente',
                'ID Interno',
                'DNI',
                'Apellido',
                'Nombre',
                'Sexo',
                'Fecha Nacimiento (AAAA-MM-DD)',
                'Edad',
                'Obra Social / Cobertura',
                'Plan',
                'Nro Afiliado / Cobertura',
                'Derivado / Recomendado por',
                'Telefono',
                'Email',
                'Direccion',
                'Profesion',
                'Condicion IVA',
                'Cant. Consultas',
                'Fecha Ultima Consulta',
                'Consultas Completas',
                'Cant. Cirugias',
                'Cirugias (Fecha, Ojo OD/OI, Procedimiento y Cirujano)',
                'Estudios Cargados',
                'Comentarios Medicos Internos'
            ], ';');

            foreach ($patients as $pt) {
                $carpeta = is_numeric($pt->code) ? (int)$pt->code : ($pt->code ?: $pt->id);
                $sortedVisits = collect($pt->visits)->sortByDesc('created_at')->values();
                $lastVisitDate = $sortedVisits->first()?->created_at ? $sortedVisits->first()->created_at->format('Y-m-d H:i') : '';

                $visitsText = $sortedVisits->map(function ($visit) {
                    $date = $visit->created_at ? $visit->created_at->format('d/m/Y H:i') : '-';
                    $doc = $visit->doctor->name ?? 'Staff';
                    $parts = ["[{$date} - {$doc}]"];
                    if ($visit->motivo_consulta) $parts[] = "Motivo: {$visit->motivo_consulta}";
                    if ($visit->diagnostico) $parts[] = "Diagnóstico: {$visit->diagnostico}";
                    if ($visit->pio) $parts[] = "PIO: {$visit->pio}";
                    if ($visit->bmc) $parts[] = "BMC: {$visit->bmc}";
                    if ($visit->obi) $parts[] = "OBI: {$visit->obi}";
                    if ($visit->otros_examen) $parts[] = "Otros: {$visit->otros_examen}";
                    if ($visit->av_od_lejos || $visit->av_oi_lejos) {
                        $parts[] = "AV/Anteojos Lejos -> OD: " . ($visit->av_od_lejos ?: '-') . " | OI: " . ($visit->av_oi_lejos ?: '-');
                    }
                    if ($visit->av_od_cerca || $visit->av_oi_cerca) {
                        $parts[] = "AV/Anteojos Cerca -> OD: " . ($visit->av_od_cerca ?: '-') . " | OI: " . ($visit->av_oi_cerca ?: '-');
                    }
                    if ($visit->antecedentes_oftalmologicos) $parts[] = "Ant. Oftalm.: {$visit->antecedentes_oftalmologicos}";
                    if ($visit->tratamiento_oftalmologico) $parts[] = "Trat.: {$visit->tratamiento_oftalmologico}";
                    if ($visit->antecedentes_generales) $parts[] = "Ant. Grales: {$visit->antecedentes_generales}";
                    if ($visit->tratamientos_generales) $parts[] = "Trat. Grales: {$visit->tratamientos_generales}";
                    return implode(' | ', $parts);
                })->implode(" || ");

                $sortedSurgeries = collect($pt->surgeries)->sortByDesc('surgery_date')->values();
                $surgeriesText = $sortedSurgeries->map(function ($surg) {
                    $date = $surg->surgery_date ? Carbon::parse($surg->surgery_date)->format('d/m/Y') : '-';
                    $ojo = $surg->eye ?: 'S/E';
                    $doc = $surg->doctor ? " ({$surg->doctor->name})" : '';
                    return "[{$date}] OJO {$ojo}: " . ($surg->notes ?: '-') . $doc;
                })->implode(" || ");

                $studiesText = collect($pt->studies)->sortByDesc('created_at')->map(function ($st) {
                    $date = $st->created_at ? $st->created_at->format('d/m/Y') : '-';
                    return "[{$date}] " . ($st->study_type ?: 'Estudio') . ": " . ($st->original_name ?: '');
                })->implode(" | ");

                $age = $pt->date_of_birth ? Carbon::parse($pt->date_of_birth)->age : '';
                $dob = $pt->date_of_birth ? Carbon::parse($pt->date_of_birth)->format('Y-m-d') : '';

                fputcsv($file, [
                    $carpeta,
                    $pt->id,
                    $pt->dni,
                    $this->sanitizeExcelString($pt->last_name),
                    $this->sanitizeExcelString($pt->first_name),
                    $this->sanitizeExcelString($pt->gender),
                    $dob,
                    $age,
                    mb_strtoupper($this->sanitizeExcelString($pt->obra_social ?: 'PARTICULAR'), 'UTF-8'),
                    $this->sanitizeExcelString($pt->plan),
                    $this->sanitizeExcelString($pt->affiliate_number),
                    $this->sanitizeExcelString($pt->recommendation),
                    $this->sanitizeExcelString($pt->phone),
                    $this->sanitizeExcelString($pt->email),
                    $this->sanitizeExcelString($pt->address),
                    $this->sanitizeExcelString($pt->profession),
                    $this->sanitizeExcelString($pt->iva_condition),
                    $sortedVisits->count(),
                    $lastVisitDate,
                    $this->sanitizeExcelString($visitsText),
                    $sortedSurgeries->count(),
                    $this->sanitizeExcelString($surgeriesText),
                    $this->sanitizeExcelString($studiesText),
                    $this->sanitizeExcelString($pt->medical_notes),
                ], ';');
            }

            fclose($file);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * Genera un Backup Clínico Completo en formato Excel Nativo Multi-Hoja (.xlsx) 100% ECMA-376:
     * - Con SharedStrings, estilos completos válidos (sin cartel de reparación en Mac/Windows ni aviso de Word).
     * - Con números y fechas reales de Excel + AutoFilter en todas las hojas para ordenar cualquier columna perfectamente.
     */
    public function exportFullBackupXlsx()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $patients = Patient::with(['visits.doctor', 'surgeries'])
            ->get()
            ->sortBy(function ($p) {
                $c = ($p->code !== null && trim((string)$p->code) !== '') ? trim((string)$p->code) : (string)$p->id;
                return is_numeric($c) ? (int)$c : (9000000 + (int)$p->id);
            })
            ->values();
        $visits = \App\Models\Visit::with(['patient', 'doctor'])->orderBy('created_at', 'desc')->get();
        $surgeries = \App\Models\PatientSurgery::with(['patient', 'doctor'])->orderBy('surgery_date', 'desc')->get();
        $appointments = \App\Models\Appointment::with(['patient', 'doctor'])->orderBy('date', 'desc')->orderBy('time', 'desc')->get();
        $assignments = \App\Models\PatientAssignment::with(['patient', 'doctor'])->orderBy('created_at', 'desc')->get();

        $mkInt = fn($v) => ($v !== null && $v !== '' && is_numeric($v)) ? ['t' => 'int', 'v' => (int)$v] : null;
        $mkNumOrStr = function ($v) {
            $clean = trim((string)($v ?? ''));
            if ($clean === '') return null;
            if (preg_match('/^[1-9]\d{0,11}$/', $clean) || $clean === '0') {
                return ['t' => 'int', 'v' => (int)$clean];
            }
            return ['t' => 'str', 'v' => $this->sanitizeExcelString($clean)];
        };
        $mkStr = function ($v) {
            $clean = $this->sanitizeExcelString($v);
            return $clean === '' ? null : ['t' => 'str', 'v' => $clean];
        };
        $mkDate = function ($v, bool $withTime = false) {
            $serial = $this->toExcelSerialDate($v, $withTime);
            return $serial !== null ? ['t' => $withTime ? 'datetime' : 'date', 'v' => $serial] : null;
        };

        // Hoja 1: Pacientes y Coberturas (Pre-ordenado numéricamente por N° Paciente de menor a mayor, sin columna ID duplicada confusa)
        $sheet1 = [[
            'Nro Paciente', 'DNI', 'Apellido', 'Nombre', 'Sexo', 'Fecha Nacimiento', 'Edad',
            'Obra Social / Cobertura', 'Plan', 'Nro Cobertura / Afiliado', 'Cant. Consultas', 'Última Consulta',
            'Último Diagnóstico', 'Cant. Cirugías', 'Derivado / Recomendado por',
            'Teléfono', 'Email', 'Dirección', 'Profesión', 'Condición IVA',
            'Comentarios Médicos (Internos)', 'Fecha Alta Ficha'
        ]];
        foreach ($patients as $p) {
            $pVisits = collect($p->visits)->sortByDesc('created_at')->values();
            $lastVisit = $pVisits->first();
            $pSurgeriesCount = collect($p->surgeries)->count();
            $carpetaVal = ($p->code !== null && trim((string)$p->code) !== '') ? trim((string)$p->code) : (string)$p->id;
            $ageVal = null;
            if (!empty($p->date_of_birth)) {
                try {
                    $a = Carbon::parse($p->date_of_birth)->age;
                    if ($a >= 0 && $a <= 120) $ageVal = $a;
                } catch (\Throwable $e) {}
            }

            $sheet1[] = [
                $mkNumOrStr($carpetaVal),
                $mkNumOrStr($p->dni),
                $mkStr($p->last_name),
                $mkStr($p->first_name),
                $mkStr($p->gender),
                $mkDate($p->date_of_birth, false),
                $mkInt($ageVal),
                $mkStr(mb_strtoupper(trim((string)($p->obra_social ?: 'PARTICULAR')), 'UTF-8')),
                $mkStr($p->plan),
                $mkStr($p->affiliate_number),
                ['t' => 'int', 'v' => $pVisits->count()],
                $mkDate($lastVisit?->created_at, true),
                $mkStr($lastVisit?->diagnostico),
                ['t' => 'int', 'v' => $pSurgeriesCount],
                $mkStr($p->recommendation),
                $mkStr($p->phone),
                $mkStr($p->email),
                $mkStr($p->address),
                $mkStr($p->profession),
                $mkStr($p->iva_condition),
                $mkStr($p->medical_notes),
                $mkDate($p->created_at, true),
            ];
        }

        // Hoja 2: Consultas Completas (incluye también fichas aún sin consultas para que ningún paciente falte al ordenar por Nro Paciente)
        $sheet2 = [[
            'Nro Paciente', 'Fecha y Hora', 'DNI', 'Apellido y Nombre', 'Obra Social', 'Nro Cobertura',
            'Médico Actuante', 'Estado', 'Motivo de Consulta', 'Diagnóstico',
            'PIO (Presión Intraocular)', 'BMC (Biomicroscopía)', 'OBI (Oftalmoscopía)', 'Otros Hallazgos / Estudios',
            'Anteojos / AV OD Lejos', 'Anteojos / AV OI Lejos', 'Anteojos / AV OD Cerca', 'Anteojos / AV OI Cerca',
            'Antecedentes Oftalmológicos', 'Medicación / Tratamiento Oftalmológico',
            'Antecedentes Generales', 'Tratamientos Generales', 'Nro Visita'
        ]];
        $patientsWithVisitsIds = [];
        foreach ($visits as $v) {
            $p = $v->patient;
            if ($p) $patientsWithVisitsIds[$p->id] = true;
            $carpetaVal = $p ? (($p->code !== null && trim((string)$p->code) !== '') ? trim((string)$p->code) : (string)$p->id) : '';
            $sheet2[] = [
                $mkNumOrStr($carpetaVal),
                $mkDate($v->created_at, true),
                $mkNumOrStr($p?->dni),
                $mkStr($p ? (trim($p->last_name) . ', ' . trim($p->first_name)) : 'Paciente Eliminado'),
                $mkStr(mb_strtoupper(trim((string)($p?->obra_social ?: 'PARTICULAR')), 'UTF-8')),
                $mkStr($p?->affiliate_number),
                $mkStr($v->doctor->name ?? 'Staff'),
                $mkStr($v->is_open ? 'Abierta' : 'Cerrada'),
                $mkStr($v->motivo_consulta),
                $mkStr($v->diagnostico),
                $mkStr($v->pio),
                $mkStr($v->bmc),
                $mkStr($v->obi),
                $mkStr($v->otros_examen),
                $mkStr($v->av_od_lejos),
                $mkStr($v->av_oi_lejos),
                $mkStr($v->av_od_cerca),
                $mkStr($v->av_oi_cerca),
                $mkStr($v->antecedentes_oftalmologicos),
                $mkStr($v->tratamiento_oftalmologico),
                $mkStr($v->antecedentes_generales),
                $mkStr($v->tratamientos_generales),
                $mkInt($v->id),
            ];
        }
        foreach ($patients as $p) {
            if (!isset($patientsWithVisitsIds[$p->id])) {
                $carpetaVal = ($p->code !== null && trim((string)$p->code) !== '') ? trim((string)$p->code) : (string)$p->id;
                $sheet2[] = [
                    $mkNumOrStr($carpetaVal),
                    $mkDate($p->created_at, true),
                    $mkNumOrStr($p->dni),
                    $mkStr(trim($p->last_name) . ', ' . trim($p->first_name)),
                    $mkStr(mb_strtoupper(trim((string)($p->obra_social ?: 'PARTICULAR')), 'UTF-8')),
                    $mkStr($p->affiliate_number),
                    null,
                    $mkStr('Ficha sin consultas aún'),
                    null, null, null, null, null, null, null, null, null, null, null, null, null, null, null,
                ];
            }
        }

        // Hoja 3: Cirugías (con Ojo OD / OI explícito)
        $sheet3 = [[
            'ID Cirugía', 'Fecha Cirugía', 'Ojo Operado (OD / OI)', 'Procedimiento / LIO / Notas Quirúrgicas',
            'Cirujano', 'Nro Paciente', 'DNI', 'Apellido y Nombre', 'Obra Social', 'Nro Cobertura'
        ]];
        foreach ($surgeries as $s) {
            $p = $s->patient;
            $carpetaVal = $p ? (($p->code !== null && trim((string)$p->code) !== '') ? trim((string)$p->code) : (string)$p->id) : '';
            $sheet3[] = [
                $mkInt($s->id),
                $mkDate($s->surgery_date, false),
                $mkStr($s->eye ?: 'S/E'),
                $mkStr($s->notes),
                $mkStr($s->doctor->name ?? 'Staff'),
                $mkNumOrStr($carpetaVal),
                $mkNumOrStr($p?->dni),
                $mkStr($p ? (trim($p->last_name) . ', ' . trim($p->first_name)) : 'Paciente Eliminado'),
                $mkStr(mb_strtoupper(trim((string)($p?->obra_social ?: 'PARTICULAR')), 'UTF-8')),
                $mkStr($p?->affiliate_number),
            ];
        }

        // Hoja 4: Turnos y Agenda
        $sheet4 = [[
            'ID Turno', 'Fecha', 'Hora', 'Apellido y Nombre', 'DNI', 'Obra Social', 'Nro Cobertura',
            'Médico / Agenda', 'Motivo', 'Notas Secretaría', 'Estado'
        ]];
        foreach ($appointments as $a) {
            $p = $a->patient;
            $sheet4[] = [
                $mkInt($a->id),
                $mkDate($a->date, false),
                $mkStr($a->time ? substr((string)$a->time, 0, 5) : ''),
                $mkStr($p ? (trim($p->last_name) . ', ' . trim($p->first_name)) : 'Paciente Eliminado'),
                $mkNumOrStr($p?->dni),
                $mkStr(mb_strtoupper(trim((string)($p?->obra_social ?: 'PARTICULAR')), 'UTF-8')),
                $mkStr($p?->affiliate_number),
                $mkStr($a->doctor->name ?? ''),
                $mkStr($a->reason),
                $mkStr($a->notes),
                $mkStr($a->status),
            ];
        }

        // Hoja 5: Tiempos de Sala de Espera y Atención
        $sheet5 = [[
            'Fecha', 'Apellido y Nombre', 'DNI', 'Etapa / Actividad', 'Hora Inicio', 'Hora Fin',
            'Minutos Transcurridos', 'Profesional', 'Observaciones'
        ]];
        foreach ($assignments as $as) {
            $p = $as->patient;
            $started = $as->started_at ? Carbon::parse($as->started_at) : null;
            $ended = $as->ended_at ? Carbon::parse($as->ended_at) : null;
            $mins = ($started && $ended) ? (int)max(0, round($started->diffInMinutes($ended))) : null;
            $sheet5[] = [
                $mkDate($as->created_at, false),
                $mkStr($p ? (trim($p->last_name) . ', ' . trim($p->first_name)) : 'Paciente Eliminado'),
                $mkNumOrStr($p?->dni),
                $mkStr($as->event_type),
                $mkStr($started ? $started->format('H:i') : ''),
                $mkStr($ended ? $ended->format('H:i') : ''),
                $mkInt($mins),
                $mkStr($as->doctor->name ?? ''),
                $mkStr($as->notes),
            ];
        }

        $sheets = [
            'Pacientes_Fichas'    => $sheet1,
            'Consultas_Completas' => $sheet2,
            'Cirugias_OD_OI'      => $sheet3,
            'Turnos_Agenda'       => $sheet4,
            'Tiempos_Sala_Espera' => $sheet5,
        ];

        $tmpBase = tempnam(sys_get_temp_dir(), 'em_xlsx_');
        $tmpFile = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::OVERWRITE | \ZipArchive::CREATE) !== true) {
            return $this->exportPatientsToExcel();
        }

        $colName = function (int $colIdx): string {
            $str = '';
            while ($colIdx >= 0) {
                $str = chr(65 + ($colIdx % 26)) . $str;
                $colIdx = intdiv($colIdx, 26) - 1;
            }
            return $str;
        };

        // Shared Strings Table (estándar nativo de Microsoft Excel)
        $sharedStringsMap = [];
        $sharedStringsList = [];
        $totalStringRefs = 0;
        $getSharedStringIdx = function (string $text) use (&$sharedStringsMap, &$sharedStringsList, &$totalStringRefs): int {
            $totalStringRefs++;
            if (!array_key_exists($text, $sharedStringsMap)) {
                $idx = count($sharedStringsList);
                $sharedStringsMap[$text] = $idx;
                $sharedStringsList[] = $text;
            }
            return $sharedStringsMap[$text];
        };

        // 1. Pre-construir worksheets en memoria para poblar SharedStrings y respetar el orden OPC exacto ([Content_Types].xml primero)
        $builtWorksheets = [];
        $definedFilterNamesXml = '';
        $idx = 1;
        foreach ($sheets as $sheetTitle => $rows) {
            $rowCount = count($rows);
            $colCount = count($rows[0] ?? []);
            $lastColRef = $colName(max(0, $colCount - 1));
            $maxRow = max(1, $rowCount);
            $dimRef = 'A1:' . $lastColRef . $maxRow;

            $colWidths = array_fill(0, $colCount, 12);
            $xmlRows = '';

            foreach ($rows as $rIdx => $row) {
                $rowNum = $rIdx + 1;
                $xmlCells = '';

                foreach ($row as $cIdx => $cell) {
                    $ref = $colName($cIdx) . $rowNum;

                    if ($rIdx === 0) {
                        $headerText = $this->sanitizeExcelString((string)$cell);
                        $colWidths[$cIdx] = max($colWidths[$cIdx], min(42, mb_strlen($headerText, 'UTF-8') + 5));
                        $ssIdx = $getSharedStringIdx($headerText);
                        $xmlCells .= '<c r="' . $ref . '" s="1" t="s"><v>' . $ssIdx . '</v></c>';
                        continue;
                    }

                    if ($cell === null || !is_array($cell)) {
                        continue;
                    }

                    $type = $cell['t'] ?? 'str';
                    $val = $cell['v'] ?? '';

                    if ($type === 'int') {
                        $numStr = (string)(int)$val;
                        $colWidths[$cIdx] = max($colWidths[$cIdx], min(24, strlen($numStr) + 3));
                        $xmlCells .= '<c r="' . $ref . '" s="2"><v>' . $numStr . '</v></c>';
                    } elseif ($type === 'date') {
                        $colWidths[$cIdx] = max($colWidths[$cIdx], 13);
                        $xmlCells .= '<c r="' . $ref . '" s="3"><v>' . $val . '</v></c>';
                    } elseif ($type === 'datetime') {
                        $colWidths[$cIdx] = max($colWidths[$cIdx], 18);
                        $xmlCells .= '<c r="' . $ref . '" s="4"><v>' . $val . '</v></c>';
                    } else {
                        $strVal = (string)$val;
                        if ($strVal === '') continue;
                        $firstLine = explode("\n", $strVal)[0] ?? $strVal;
                        $colWidths[$cIdx] = max($colWidths[$cIdx], min(45, mb_strlen($firstLine, 'UTF-8') + 3));
                        $ssIdx = $getSharedStringIdx($strVal);
                        $xmlCells .= '<c r="' . $ref . '" s="0" t="s"><v>' . $ssIdx . '</v></c>';
                    }
                }

                $xmlRows .= '<row r="' . $rowNum . '">' . $xmlCells . '</row>';
            }

            $colsXml = '<cols>';
            foreach ($colWidths as $cIdx => $w) {
                $colNum = $cIdx + 1;
                $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';

            $autoFilterXml = '';
            if ($maxRow > 1) {
                $autoFilterXml = '<autoFilter ref="' . $dimRef . '"/>';
                $safeSheetRef = htmlspecialchars(mb_substr($sheetTitle, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $localSheetId = $idx - 1;
                $definedFilterNamesXml .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $localSheetId . '" hidden="1">'
                    . $safeSheetRef . '!$A$1:$' . $lastColRef . '$' . $maxRow
                    . '</definedName>';
            }

            $tabSelected = ($idx === 1) ? ' tabSelected="1"' : '';
            $builtWorksheets[$idx] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<dimension ref="' . $dimRef . '"/>'
                . '<sheetViews><sheetView' . $tabSelected . ' workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews>'
                . '<sheetFormatPr baseColWidth="10" defaultColWidth="10" defaultRowHeight="15"/>'
                . $colsXml
                . '<sheetData>' . $xmlRows . '</sheetData>'
                . $autoFilterXml
                . '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
                . '</worksheet>';

            $idx++;
        }

        // 2. [Content_Types].xml (Entrada #0 del paquete OPC, igual que Microsoft Excel Desktop)
        $sheetOverrides = '';
        $idx = 1;
        foreach ($sheets as $_ => $__) {
            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet' . $idx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $idx++;
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . $sheetOverrides
            . '</Types>');

        // 3. _rels/.rels
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>');

        // 4. xl/workbook.xml & xl/_rels/workbook.xml.rels (incluyendo _xlnm._FilterDatabase requerido por Excel para Mac)
        $workbookSheets = '';
        $workbookRels = '';
        $titlesOfPartsXml = '';
        $idx = 1;
        foreach ($sheets as $sheetTitle => $_) {
            $safeTitle = htmlspecialchars(mb_substr($sheetTitle, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $workbookSheets .= '<sheet name="' . $safeTitle . '" sheetId="' . $idx . '" r:id="rId' . $idx . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $idx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $idx . '.xml"/>';
            $titlesOfPartsXml .= '<vt:lpstr>' . $safeTitle . '</vt:lpstr>';
            $idx++;
        }
        $workbookRels .= '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '<Relationship Id="rIdSharedStrings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';

        $definedNamesBlock = $definedFilterNamesXml !== '' ? '<definedNames>' . $definedFilterNamesXml . '</definedNames>' : '';

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<fileVersion appName="xl" lastEdited="7" lowestEdited="7" rupBuild="30625"/>'
            . '<workbookPr/>'
            . '<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="14000"/></bookViews>'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . $definedNamesBlock
            . '<calcPr calcId="0"/>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRels
            . '</Relationships>');

        // 5. xl/worksheets/sheet1..5.xml
        foreach ($builtWorksheets as $wIdx => $wXml) {
            $zip->addFromString('xl/worksheets/sheet' . $wIdx . '.xml', $wXml);
        }

        // 6. xl/styles.xml (100% conforme a Microsoft Excel Desktop Mac & Windows)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="dd/mm/yyyy"/>'
            . '<numFmt numFmtId="165" formatCode="dd/mm/yyyy hh:mm"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3C72"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="1" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>');

        // 7. xl/sharedStrings.xml
        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $totalStringRefs . '" uniqueCount="' . count($sharedStringsList) . '">';
        foreach ($sharedStringsList as $sItem) {
            $escaped = htmlspecialchars($sItem, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $preserve = (preg_match('/^\s|\s$|\n/', $sItem)) ? ' xml:space="preserve"' : '';
            $ssXml .= '<si><t' . $preserve . '>' . $escaped . '</t></si>';
        }
        $ssXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);

        // 8. docProps/core.xml & docProps/app.xml (Metadatos oficiales de Microsoft Excel)
        $isoNow = gmdate('Y-m-d\TH:i:s\Z');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>Cortalezzi Vision</dc:creator>'
            . '<cp:lastModifiedBy>Cortalezzi Vision</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $isoNow . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $isoNow . '</dcterms:modified>'
            . '</cp:coreProperties>');

        $sheetTotalCount = count($sheets);
        $zip->addFromString('docProps/app.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>Microsoft Excel</Application>'
            . '<DocSecurity>0</DocSecurity>'
            . '<ScaleCrop>false</ScaleCrop>'
            . '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>' . $sheetTotalCount . '</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            . '<TitlesOfParts><vt:vector size="' . $sheetTotalCount . '" baseType="lpstr">' . $titlesOfPartsXml . '</vt:vector></TitlesOfParts>'
            . '<LinksUpToDate>false</LinksUpToDate>'
            . '<SharedDoc>false</SharedDoc>'
            . '<HyperlinksChanged>false</HyperlinksChanged>'
            . '<AppVersion>16.0300</AppVersion>'
            . '</Properties>');

        $zip->close();

        $xlsxBytes = @file_get_contents($tmpFile);
        @unlink($tmpFile);

        if ($xlsxBytes === false || strlen($xlsxBytes) < 100) {
            return $this->exportPatientsToExcel();
        }

        $filename = 'CortalezziVision_Backup_' . date('Y-m-d_His') . '.xlsx';
        return response($xlsxBytes, 200, [
            'Content-Type'              => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'       => 'attachment; filename="' . $filename . '"',
            'Content-Length'            => (string)strlen($xlsxBytes),
            'Content-Transfer-Encoding' => 'binary',
            'Cache-Control'             => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'                    => 'no-cache',
            'Expires'                   => '0',
        ]);
    }

    /**
     * Genera y descarga una copia de seguridad íntegra de la Base de Datos (SQL nativo sin error de orderBy en tablas pivote).
     */
    public function backupDatabase()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $databaseName = config('database.connections.mysql.database');
        $tables = \Illuminate\Support\Facades\DB::select('SHOW TABLES');
        $keyName = 'Tables_in_' . $databaseName;

        $response = new StreamedResponse(function () use ($tables, $keyName, $databaseName) {
            $handle = fopen('php://output', 'w');
            $pdo = \Illuminate\Support\Facades\DB::getPdo();

            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- CORTALEZZI VISIÓN / ELEVEN MED\n");
            fwrite($handle, "-- Resguardo Completo de Base de Datos\n");
            fwrite($handle, "-- Base de datos: {$databaseName}\n");
            fwrite($handle, "-- Fecha y Hora: " . date('d/m/Y H:i:s') . "\n");
            fwrite($handle, "-- --------------------------------------------------------\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
            fwrite($handle, "SET time_zone = \"+00:00\";\n\n");

            foreach ($tables as $tableObj) {
                $tableName = $tableObj->$keyName ?? array_values((array)$tableObj)[0];

                $createRes = \Illuminate\Support\Facades\DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createSql = $createRes[0]->{'Create Table'} ?? null;

                if ($createSql) {
                    fwrite($handle, "-- --------------------------------------------------------\n");
                    fwrite($handle, "-- Estructura de tabla para `{$tableName}`\n");
                    fwrite($handle, "-- --------------------------------------------------------\n");
                    fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                    fwrite($handle, $createSql . ";\n\n");
                }

                $count = \Illuminate\Support\Facades\DB::table($tableName)->count();
                if ($count > 0) {
                    fwrite($handle, "-- Volcado de datos para `{$tableName}` ({$count} registros)\n");
                    foreach (\Illuminate\Support\Facades\DB::table($tableName)->cursor() as $row) {
                        $rowArray = (array)$row;
                        $columns = array_map(fn($col) => "`{$col}`", array_keys($rowArray));
                        $values = array_map(function ($val) use ($pdo) {
                            if (is_null($val)) return 'NULL';
                            return $pdo->quote((string)$val);
                        }, array_values($rowArray));

                        fwrite($handle, "INSERT INTO `{$tableName}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n");
                    }
                    fwrite($handle, "\n");
                }
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);
        });

        $filename = 'Backup_CortalezziVision_' . date('Y-m-d_His') . '.sql';
        $response->headers->set('Content-Type', 'application/sql; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $response;
    }

    /**
     * Guarda una nueva obra social
     */
    public function storeObraSocial(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:obra_socials,name',
            'color' => 'nullable|string|max:7'
        ]);
        \App\Models\ObraSocial::create([
            'name' => $request->name,
            'color' => $request->color ?? '#5e6ad2'
        ]);
        \Illuminate\Support\Facades\Cache::forget('os_color_' . md5($request->name));
        return back()->with('success', 'Obra Social / Cobertura creada exitosamente.');
    }

    /**
     * Elimina una obra social
     */
    public function destroyObraSocial(\App\Models\ObraSocial $obraSocial)
    {
        $obraSocial->delete();
        return back()->with('success', 'Obra Social eliminada exitosamente.');
    }

    /**
     * Carga o actualiza los pacientes históricos de muestra del Viejo Eleven con todo su historial clínico.
     */
    public function importLegacySample()
    {
        $res = \App\Services\LegacyElevenImporter::provisionClinicUsersAndSample();
        $cnt = count($res['sample_patients'] ?? []);
        return back()->with('success', "Se integraron exitosamente {$cnt} pacientes históricos del Viejo Eleven con todas sus consultas y cirugías previas.");
    }

    /**
     * Actualiza el piso correlativo de N° de Paciente del Viejo Eleven y la URL puente opcional de estudios antiguos.
     */
    public function updateLegacySettings(Request $request)
    {
        $validated = $request->validate([
            'legacy_patient_number_floor' => 'required|integer|min:0|max:999999',
            'legacy_studies_base_url' => 'nullable|string|max:500',
        ]);

        $settings = Patient::getSystemSettings();
        $settings['legacy_patient_number_floor'] = (int)$validated['legacy_patient_number_floor'];
        $settings['legacy_studies_base_url'] = trim((string)($validated['legacy_studies_base_url'] ?? ''));

        @file_put_contents(storage_path('app/system_settings.json'), json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Numeración correlativa y parámetros de estudios del Viejo Eleven actualizados. Próximo N° de paciente nuevo: #' . Patient::nextCorrelativeNumber());
    }

    /**
     * Importa un archivo .SQL completo del Viejo Eleven (Pacientes + Consultas + Cirugías + Estudios).
     */
    public function importLegacySql(Request $request)
    {
        $request->validate([
            'legacy_sql_file' => 'required|file|max:102400',
        ]);

        if ($request->boolean('purge_test_first') && auth()->user() && auth()->user()->hasRole('administrador')) {
            $this->purgeTestPatients();
        }

        $tmpPath = $request->file('legacy_sql_file')->getRealPath();
        $stats = \App\Services\LegacyElevenImporter::importFullSqlDump($tmpPath, auth()->id());

        return back()->with(
            'success',
            "Backup del Viejo Eleven integrado con éxito: {$stats['patients_processed']} pacientes procesados, {$stats['visits_imported']} consultas nuevas sumadas, {$stats['surgeries_imported']} cirugías sumadas y {$stats['studies_imported']} estudios vinculados. Próximo N° correlativo: #" . Patient::nextCorrelativeNumber()
        );
    }
}
