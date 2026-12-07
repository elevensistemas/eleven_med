<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Patient;
use App\Models\Visit;
use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\PatientSurgery;
use App\Models\PatientStudy;
use App\Models\PatientAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ChatItController extends Controller
{
    public function index()
    {
        return view('chatit.index');
    }

    /**
     * Transcribe audio grabado por micrófono (Mac Safari audio/mp4, iPhone, Chrome audio/webm, WAV, etc.)
     * usando Groq Whisper (whisper-large-v3-turbo) con vocabulario clínico oftalmológico en español.
     */
    public function transcribe(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|max:15360',
        ]);

        $apiKey = env('GROQ_API_KEY');
        if (empty($apiKey) || $apiKey === 'tu_clave_aqui') {
            return response()->json(['error' => 'GROQ_API_KEY no configurada en el servidor.'], 400);
        }

        $file = $request->file('audio');
        $mime = $file->getMimeType() ?: 'audio/webm';
        $origName = $file->getClientOriginalName() ?: 'audio.webm';
        if (!preg_match('/\.(webm|mp4|m4a|mp3|mpeg|mpga|wav|ogg)$/i', $origName)) {
            $ext = str_contains($mime, 'mp4') || str_contains($mime, 'm4a') ? 'm4a'
                : (str_contains($mime, 'ogg') ? 'ogg' : (str_contains($mime, 'wav') ? 'wav' : 'webm'));
            $origName = 'voz_consulta.' . $ext;
        }

        try {
            foreach (['whisper-large-v3-turbo', 'whisper-large-v3'] as $wModel) {
                $response = Http::withToken($apiKey)
                    ->timeout(25)
                    ->attach('file', file_get_contents($file->getRealPath()), $origName)
                    ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                        'model'            => $wModel,
                        'language'         => 'es',
                        'response_format'  => 'json',
                        'temperature'      => '0',
                        'prompt'           => 'Consultorio oftalmológico Cortalezzi Visión. Pacientes, cirugías, noviembre, facoemulsificación, catarata, Avastin, Eylea, vitrectomía, glaucoma, OSDE, PAMI, PIO, BMC, OBI, ojo derecho OD, ojo izquierdo OI.',
                    ]);

                if ($response->successful()) {
                    $text = trim((string)($response->json('text') ?? ''));
                    return response()->json(['success' => true, 'text' => $text]);
                }
                if ($response->status() !== 404) {
                    break;
                }
            }

            return response()->json([
                'error' => 'No se pudo transcribir el audio (' . $response->status() . '). Intentá hablar más cerca del micrófono.',
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Error de conexión al transcribir voz: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ejecuta una petición a Groq Chat Completions con:
     * 1) Modelo primario activo 2026 (`openai/gpt-oss-120b`) + fallback (`openai/gpt-oss-20b`, Llama 4) ante 429/503.
     * 2) Recuperación automática ante cualquier HTTP 400 con tools (`tool_use_failed` / argumentos nulos).
     */
    protected function callGroqWithFallback(string $apiKey, array $basePayload, bool $allowToolRecovery = true): array
    {
        $url = 'https://api.groq.com/openai/v1/chat/completions';
        $configured = config('services.groq.model') ?: env('GROQ_MODEL', 'openai/gpt-oss-120b');
        $models = array_values(array_unique([
            $configured,
            'openai/gpt-oss-120b',
            'openai/gpt-oss-20b',
            'meta-llama/llama-4-scout-17b-16e-instruct',
            'meta-llama/llama-4-maverick-17b-128e-instruct',
        ]));

        $primaryStatus = 500;
        $primaryBody = '';

        foreach ($models as $mIdx => $modelName) {
            $payload = $basePayload;
            $payload['model'] = $modelName;

            $resp = Http::withToken($apiKey)->timeout(30)->post($url, $payload);
            if ($resp->successful()) {
                return ['ok' => true, 'data' => $resp->json(), 'model' => $modelName];
            }

            $st = $resp->status();
            $bd = $resp->body();
            if ($mIdx === 0 || $st !== 404) {
                $primaryStatus = $st;
                $primaryBody = $bd;
            }

            // Si el modelo no existe (404), pasar inmediatamente al siguiente sin pisar el estado real
            if ($st === 404) {
                continue;
            }

            $errJson = $resp->json() ?: [];

            // Recuperación automática ante cualquier HTTP 400 cuando había tools adjuntas
            if ($allowToolRecovery && $st === 400 && isset($payload['tools'])) {
                $failedGen = trim((string)($errJson['error']['failed_generation'] ?? ''));
                if ($failedGen !== '') {
                    // Detectar nombre de herramienta llamada aunque el JSON tenga null o formato parcial
                    foreach (['get_clinic_statistics', 'lookup_patient_history', 'check_doctor_agenda', 'check_waiting_room', 'create_patient_visit', 'schedule_patient_appointment', 'memorize_information'] as $knownTool) {
                        if (str_contains($failedGen, $knownTool)) {
                            $extractedArgs = [];
                            if (preg_match('/"arguments"\s*:\s*(\{[\s\S]*?\})\s*\}?\s*$/', $failedGen, $am)) {
                                $dec = json_decode($am[1], true);
                                if (is_array($dec)) $extractedArgs = $dec;
                            } elseif (preg_match('/\{[\s\S]*\}/', $failedGen, $jm)) {
                                $dec = json_decode($jm[0], true);
                                if (is_array($dec)) {
                                    $extractedArgs = isset($dec['arguments']) && is_array($dec['arguments']) ? $dec['arguments'] : $dec;
                                }
                            }
                            return [
                                'ok' => true,
                                'model' => $modelName,
                                'data' => [
                                    'choices' => [[
                                        'message' => [
                                            'role' => 'assistant',
                                            'content' => null,
                                            'tool_calls' => [[
                                                'id' => 'call_rec_' . uniqid(),
                                                'type' => 'function',
                                                'function' => [
                                                    'name' => $knownTool,
                                                    'arguments' => json_encode($extractedArgs),
                                                ],
                                            ]],
                                        ],
                                    ]],
                                ],
                            ];
                        }
                    }
                }

                // Si fue otro 400 de esquema de tools, ejecutar get_clinic_statistics preventivamente o responder sin tools
                $noToolPayload = $payload;
                unset($noToolPayload['tools'], $noToolPayload['tool_choice']);
                $retryResp = Http::withToken($apiKey)->timeout(25)->post($url, $noToolPayload);
                if ($retryResp->successful()) {
                    return ['ok' => true, 'data' => $retryResp->json(), 'model' => $modelName];
                }
            }

            // Si es 429 (cuota por minuto), hacer pequeña pausa de 1s y probar el siguiente modelo (ej. gpt-oss-20b)
            if ($st === 429) {
                usleep(900000);
                continue;
            }

            if (in_array($st, [503, 502, 400], true)) {
                continue;
            }
        }

        return ['ok' => false, 'status' => $primaryStatus, 'body' => $primaryBody];
    }

    /**
     * Convierte nombre de mes en español o número ("noviembre", "nov", "11") a entero 1..12.
     */
    protected function parseMonthParam($mesRaw): ?int
    {
        if ($mesRaw === null || $mesRaw === '') return null;
        $clean = mb_strtolower(trim((string)$mesRaw), 'UTF-8');
        if ($clean === '' || $clean === 'null' || $clean === 'todos') return null;
        if (is_numeric($clean)) {
            $m = (int)$clean;
            return ($m >= 1 && $m <= 12) ? $m : null;
        }
        $map = [
            'ene' => 1, 'enero' => 1,
            'feb' => 2, 'febrero' => 2,
            'mar' => 3, 'marzo' => 3,
            'abr' => 4, 'abril' => 4,
            'may' => 5, 'mayo' => 5,
            'jun' => 6, 'junio' => 6,
            'jul' => 7, 'julio' => 7,
            'ago' => 8, 'agosto' => 8,
            'sep' => 9, 'sept' => 9, 'septiembre' => 9, 'setiembre' => 9,
            'oct' => 10, 'octubre' => 10,
            'nov' => 11, 'noviembre' => 11,
            'dic' => 12, 'diciembre' => 12,
        ];
        foreach ($map as $k => $num) {
            if (str_starts_with($clean, $k)) return $num;
        }
        return null;
    }

    public function ask(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:1500'
        ]);

        $apiKey = env('GROQ_API_KEY');
        if (empty($apiKey) || $apiKey === 'tu_clave_aqui') {
            return response()->json([
                'error' => 'API Key de Groq Cloud no configurada en .env.'
            ], 400);
        }

        $user = Auth::user();
        $mesesEs = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

        // --- 1. Resumen Global Exacto en Vivo de TODA la Clínica ---
        $totalPacientes = Patient::count();
        $totalConsultasGlobal = Visit::count();
        $totalCirugiasGlobal = PatientSurgery::count();
        $totalEstudiosGlobal = PatientStudy::count();

        $now = Carbon::now('America/Argentina/Buenos_Aires');
        $hoy = $now->format('Y-m-d');
        $horaActual = $now->format('H:i');

        $consultasMesActual = Visit::whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();

        $turnosProximos = Appointment::where('date', '>=', $hoy)
            ->where('date', '<=', $now->copy()->addDays(7)->format('Y-m-d'))
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        // Diagnósticos frecuentes en toda la base clínica
        $diagnosticosRaw = Visit::whereNotNull('diagnostico')->where('diagnostico', '!=', '')->limit(500)->pluck('diagnostico');
        $diagnosticosList = collect();
        foreach ($diagnosticosRaw as $d) {
            foreach (preg_split('/[,;\/]+/', (string)$d) as $w) {
                $clean = trim(mb_strtolower(preg_replace('/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/u', '', $w)));
                if (mb_strlen($clean) > 3 && !in_array($clean, ['paciente', 'presenta', 'ambos', 'ojos', 'derecho', 'izquierdo'])) {
                    $diagnosticosList->push($clean);
                }
            }
        }
        $topDiagnosticos = $diagnosticosList->countBy()->sortDesc()->take(8)->map(fn($c, $w) => ucfirst($w) . " ({$c}x)")->implode(', ') ?: 'Sin diagnósticos frecuentes aún';

        // Resumen rápido de cirugías por mes (últimos 18 meses con actividad) para respuestas inmediatas y exactas
        $cirugiasPorMesSnapshot = PatientSurgery::whereNotNull('surgery_date')
            ->selectRaw("DATE_FORMAT(surgery_date, '%Y-%m') as ym, COUNT(*) as total_qx, COUNT(DISTINCT patient_id) as pacientes_operados")
            ->groupBy('ym')
            ->orderByDesc('ym')
            ->limit(18)
            ->get()
            ->map(function ($r) use ($mesesEs) {
                [$y, $m] = array_pad(explode('-', $r->ym), 2, '01');
                $mLabel = ($mesesEs[(int)$m] ?? $m) . ' ' . $y;
                return "{$mLabel} ({$r->ym}): {$r->total_qx} cirugías en {$r->pacientes_operados} paciente(s)";
            })->implode(' | ');

        // Si la base actual tiene <= 50 pacientes, incluir índice compacto directo para que responda al instante sin fallar
        $indicePacientesDirecto = '';
        if ($totalPacientes <= 50) {
            $indicePacientesDirecto = Patient::orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'code', 'first_name', 'last_name', 'dni', 'obra_social'])
                ->map(fn($p) => '#' . ($p->code ?: $p->id) . ' ' . $p->last_name . ', ' . $p->first_name . ' (DNI ' . ($p->dni ?: 'S/D') . ', ' . ($p->obra_social ?: 'Particular') . ')')
                ->implode('; ');
        }

        $ultimoPacienteObj = Visit::with('patient')->orderBy('created_at', 'desc')->first();
        $ultimoPaciente = ($ultimoPacienteObj && $ultimoPacienteObj->patient)
            ? $ultimoPacienteObj->patient->last_name . ', ' . $ultimoPacienteObj->patient->first_name . ' (' . $ultimoPacienteObj->created_at->format('d/m/Y H:i') . ') - Diagnóstico: ' . ($ultimoPacienteObj->diagnostico ?: 'No registrado')
            : 'Ninguno';

        $diasMapa = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 7=>'Domingo'];
        $doctoresString = '';
        $schedules = DoctorSchedule::with('doctor')->get()->groupBy('doctor_id');
        foreach ($schedules as $docSchedules) {
            if ($docSchedules->first()?->doctor) {
                $docName = $docSchedules->first()->doctor->name;
                $dias = $docSchedules->map(fn($s) => ($diasMapa[$s->day_of_week] ?? '') . ' de ' . substr($s->start_time, 0, 5) . ' a ' . substr($s->end_time, 0, 5))->implode(', ');
                $doctoresString .= " {$docName} ({$dias}).";
            }
        }

        $memoryFilePath = storage_path('app/ai_memory/' . $user->id . '_memory.txt');
        $userMemory = file_exists($memoryFilePath) ? file_get_contents($memoryFilePath) : 'Ninguna regla personal guardada todavía.';

        $proximosTurnosHoy = Appointment::with('patient')
            ->where('date', $hoy)
            ->where('time', '>=', $now->format('H:i:00'))
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('time', 'asc')
            ->take(8)
            ->get();

        $agendaHoyStr = $proximosTurnosHoy->isEmpty()
            ? 'No hay más pacientes agendados para lo que resta de hoy.'
            : $proximosTurnosHoy->map(fn($t) => '- ' . substr($t->time, 0, 5) . ' hs: ' . ($t->patient ? "{$t->patient->last_name}, {$t->patient->first_name}" : 'Paciente') . ' (' . ($t->reason ?: 'Consulta') . ')')->implode("\n");

        $contextString = "Eres la Inteligencia Clínica y Analítica de Cortalezzi Visión (Eleven Med).\n"
            . "Hablas con: {$user->name} (oftalmólogo / equipo del consultorio). Sé directo, preciso, ejecutivo y útil. JAMÁS digas 'consulte a un oftalmólogo' ni pidas DNI uno por uno cuando te hacen una pregunta global sobre la base de datos.\n\n"
            . "--- DATOS REALES EN VIVO DE LA BASE DE DATOS (HOY {$hoy} {$horaActual} hs) ---\n"
            . "- Total exacto de pacientes en la base de datos: {$totalPacientes}\n"
            . "- Total histórico de consultas clínicas: {$totalConsultasGlobal} (Consultas este mes actual: {$consultasMesActual})\n"
            . "- Total histórico de cirugías registradas: {$totalCirugiasGlobal}\n"
            . "- Cirugías desglosadas por mes (histórico reciente): " . ($cirugiasPorMesSnapshot ?: 'Sin cirugías registradas') . "\n"
            . "- Total estudios cargados: {$totalEstudiosGlobal}\n"
            . "- Turnos agendados próximos 7 días: {$turnosProximos}\n"
            . "- Diagnósticos más frecuentes: {$topDiagnosticos}\n"
            . "- Última consulta registrada: {$ultimoPaciente}\n"
            . ($indicePacientesDirecto !== '' ? "- Nómina completa actual de pacientes ({$totalPacientes}): {$indicePacientesDirecto}\n" : '')
            . "- Horarios configurados del staff:{$doctoresString}\n"
            . "- Agenda restante de hoy:\n{$agendaHoyStr}\n\n"
            . "--- PREFERENCIAS RECORDADAS PARA ESTE USUARIO ---\n{$userMemory}\n\n"
            . "--- REGLAS DE HERRAMIENTAS ---\n"
            . "1. Para CUALQUIER pregunta estadística, global, por mes (ej: 'cuántos se operaron en noviembre', 'qué cirugías se registraron en toda la base', 'nombre de todos los pacientes', 'pacientes por cobertura', 'qué ojo se operó más', 'edades promedio', 'ausentismo'), LLAMA A `get_clinic_statistics`! NUNCA respondas que necesitas revisar paciente por paciente.\n"
            . "2. Para ver la historia clínica detallada de UN paciente puntual, llama a `lookup_patient_history`.\n"
            . "3. Para ver la agenda de una fecha puntual, llama a `check_doctor_agenda`.\n"
            . "4. Para saber quién está ahora en sala de espera / dilatación, llama a `check_waiting_room`.\n"
            . "5. Para agendar turno, llama a `schedule_patient_appointment` primero con `confirm_save: false`.\n"
            . "6. Si piden un gráfico, incluye `[CHART:bar|Titulo|Etiqueta1:Valor1,Etiqueta2:Valor2]` (o `pie`/`doughnut`).\n"
            . "7. Prohibido mostrar JSON crudo o código técnico al usuario.";

        $tools = [
            [
                "type" => "function",
                "function" => [
                    "name" => "get_clinic_statistics",
                    "description" => "Consulta global de toda la base de datos de la clínica: devuelve cantidad y listado de pacientes, distribución por sexo, edades y cobertura, consultas por año/mes/día/hora, cirugías totales y filtradas por año y/o mes (ej. noviembre = '11') con detalle de pacientes operados, ojo OD vs OI, tipos de cirugía, intervalos entre cirugías, estudios, tiempos de sala y ausentismo.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "anio" => [
                                "type" => "string",
                                "description" => "Año opcional como texto (ej: '2026' o '2022'). Omitir o enviar '' para todos los años. Nunca enviar null."
                            ],
                            "mes" => [
                                "type" => "string",
                                "description" => "Mes opcional como texto ('1' al '12' o 'noviembre'). Omitir o enviar '' para todos los meses. Nunca enviar null."
                            ],
                            "cobertura" => [
                                "type" => "string",
                                "description" => "Obra social opcional (ej: 'OSDE', 'PARTICULAR'). Omitir o enviar '' para todas. Nunca enviar null."
                            ]
                        ]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "lookup_patient_history",
                    "description" => "Busca la historia clínica completa, consultas, cirugías, estudios y turnos de UN paciente específico por apellido, nombre o DNI.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "nombre_paciente" => [
                                "type" => "string",
                                "description" => "Nombre, apellido o DNI del paciente (ej: 'Buks', 'Lago', '4378683')."
                            ]
                        ],
                        "required" => ["nombre_paciente"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "check_doctor_agenda",
                    "description" => "Consulta los turnos agendados para una fecha específica (YYYY-MM-DD).",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "fecha" => [
                                "type" => "string",
                                "description" => "Fecha en formato YYYY-MM-DD."
                            ]
                        ]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "check_waiting_room",
                    "description" => "Consulta quiénes están en este momento en Sala de Espera, Dilatación, Estudios o Consultorio y cuántos minutos llevan.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => (object)[]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "create_patient_visit",
                    "description" => "Registra una nueva visita clínica cuando el médico ya confirmó paciente, motivo y diagnóstico.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "nombre_paciente" => ["type" => "string"],
                            "motivo_consulta" => ["type" => "string"],
                            "diagnostico" => ["type" => "string"],
                            "tratamiento" => ["type" => "string"]
                        ],
                        "required" => ["nombre_paciente", "motivo_consulta", "diagnostico"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "schedule_patient_appointment",
                    "description" => "Revisa disponibilidad (confirm_save=false) o confirma un turno en agenda (confirm_save=true).",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "nombre_paciente" => ["type" => "string"],
                            "doctor_name" => ["type" => "string"],
                            "fecha_deseada" => ["type" => "string", "description" => "YYYY-MM-DD"],
                            "hora_deseada" => ["type" => "string", "description" => "HH:MM o 00:00"],
                            "confirm_save" => ["type" => "boolean"]
                        ],
                        "required" => ["nombre_paciente", "fecha_deseada", "hora_deseada", "confirm_save"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "memorize_information",
                    "description" => "Guarda una regla o preferencia permanente indicada por el médico.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "informacion" => ["type" => "string"]
                        ],
                        "required" => ["informacion"]
                    ]
                ]
            ],
        ];

        $messages = [
            ["role" => "system", "content" => $contextString]
        ];

        // Limitar y sanear historial conversacional (ignorar burbujas previas de error para no contaminar el contexto)
        $historyData = $request->input('history');
        if (is_array($historyData)) {
            $cleanHistory = [];
            foreach ($historyData as $msg) {
                if (!isset($msg['role'], $msg['content'])) continue;
                $c = trim((string)$msg['content']);
                if ($c === '' || str_starts_with($c, '⚠️') || str_contains($c, 'tool_use_failed') || str_contains($c, 'Error de respuesta de Groq')) {
                    continue;
                }
                if (in_array($msg['role'], ['user', 'assistant', 'system'], true)) {
                    $cleanHistory[] = ["role" => $msg['role'], "content" => $c];
                }
            }
            // Evitar duplicar el prompt actual si el frontend ya lo incluyó al final
            if (!empty($cleanHistory) && end($cleanHistory)['role'] === 'user' && end($cleanHistory)['content'] === trim($request->prompt)) {
                array_pop($cleanHistory);
            }
            foreach (array_slice($cleanHistory, -8) as $m) {
                $messages[] = $m;
            }
        }

        $messages[] = ["role" => "user", "content" => trim($request->prompt)];

        // Guardar log de conversación para auditoría en Configuración
        $chatDir = storage_path('app/ai_chats');
        if (!file_exists($chatDir)) {
            @mkdir($chatDir, 0755, true);
        }
        $logHistory = is_array($historyData) ? array_slice($historyData, -18) : [];
        $logHistory[] = ["role" => "user", "content" => trim($request->prompt)];
        @file_put_contents($chatDir . '/' . $user->id . '_chat.json', json_encode($logHistory, JSON_UNESCAPED_UNICODE));

        $payload = [
            "messages"    => $messages,
            "tools"       => $tools,
            "tool_choice" => "auto",
            "temperature" => 0.3,
            "max_tokens"  => 1200,
        ];

        try {
            $res1 = $this->callGroqWithFallback($apiKey, $payload, true);
            if (!$res1['ok']) {
                // Respaldo inteligente directo contra MySQL ante límite de cuota por minuto (429) para que JAMÁS falle al médico
                $smartDirect = $this->answerDirectlyFromDatabase(trim($request->prompt), $user, $topDiagnosticos, $mesesEs);
                if ($smartDirect !== null) {
                    return response()->json(['success' => true, 'reply' => $smartDirect]);
                }
                if (($res1['status'] ?? 500) === 429) {
                    return response()->json(['error' => 'La IA está procesando muchas consultas simultáneas. Esperá unos segundos y volvé a enviar.'], 429);
                }
                return response()->json(['error' => 'No se pudo obtener respuesta del motor IA (' . ($res1['status'] ?? 500) . ').'], 500);
            }

            $data = $res1['data'];
            $messageResponse = $data['choices'][0]['message'] ?? null;

            if (!empty($messageResponse['tool_calls'])) {
                $toolCall = $messageResponse['tool_calls'][0];
                $funcName = $toolCall['function']['name'] ?? '';
                $args = json_decode($toolCall['function']['arguments'] ?? '{}', true) ?: [];
                $functionResponseData = $this->executeToolCall($funcName, $args, $user, $topDiagnosticos, $mesesEs);

                // Segundo viaje limpio de síntesis textual directa (sin bloques tool_calls que fallen entre modelos distintos)
                $secondMessages = $messages;
                $secondMessages[] = [
                    "role"    => "system",
                    "content" => "RESULTADO EXACTO DE LA HERRAMIENTA `{$funcName}` EJECUTADA EN LA BASE DE DATOS MYSQL:\n"
                        . json_encode($functionResponseData, JSON_UNESCAPED_UNICODE)
                        . "\n\nINSTRUCCIÓN: Responde ahora directamente en español claro, bien ordenado y profesional a la consulta del médico usando estos datos exactos. No muestres JSON ni nombres de funciones.",
                ];

                $secondPayload = [
                    "messages"    => $secondMessages,
                    "temperature" => 0.25,
                    "max_tokens"  => 1400,
                ];

                $res2 = $this->callGroqWithFallback($apiKey, $secondPayload, false);
                if ($res2['ok']) {
                    $finalReply = trim((string)($res2['data']['choices'][0]['message']['content'] ?? ''));
                    if ($finalReply !== '') {
                        return response()->json(['success' => true, 'reply' => $finalReply]);
                    }
                }

                // Fallback legible directo desde PHP si el segundo viaje devolvió vacío o cuota
                return response()->json([
                    'success' => true,
                    'reply'   => $this->formatFallbackSummary($funcName, $functionResponseData),
                ]);
            }

            $replyContent = trim((string)($messageResponse['content'] ?? ''));
            if ($replyContent === '') {
                $replyContent = "Actualmente hay **{$totalPacientes} pacientes**, **{$totalConsultasGlobal} consultas** y **{$totalCirugiasGlobal} cirugías** registradas en la base de datos.";
            }
            return response()->json(['success' => true, 'reply' => $replyContent]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Error procesando la consulta en el asistente IA: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ejecuta la herramienta solicitada por el modelo IA contra la base de datos MySQL.
     */
    protected function executeToolCall(string $funcName, array $args, User $user, string $topDiagnosticos, array $mesesEs): array
    {
        if ($funcName === 'get_clinic_statistics') {
            $rawYear = trim((string)($args['anio'] ?? ''));
            $filterYear = (is_numeric($rawYear) && (int)$rawYear >= 1990 && (int)$rawYear <= 2100) ? (int)$rawYear : null;
            $filterMonth = $this->parseMonthParam($args['mes'] ?? null);
            $filterCobertura = trim((string)($args['cobertura'] ?? ''));
            if (strtolower($filterCobertura) === 'null' || strtolower($filterCobertura) === 'todas') {
                $filterCobertura = '';
            }

            // 1. Pacientes
            $patientsQ = Patient::withCount(['visits', 'surgeries'])->orderBy('last_name')->orderBy('first_name');
            if ($filterCobertura !== '') {
                $patientsQ->where('obra_social', 'like', "%{$filterCobertura}%");
            }
            $allPatientsRows = $patientsQ->get();

            $porSexo = ['Femenino' => 0, 'Masculino' => 0, 'Sin especificar' => 0];
            $porObraSocial = [];
            $osAgesSum = [];
            $osAgesCount = [];
            $ageBuckets = ['0-17' => 0, '18-39' => 0, '40-64' => 0, '65+' => 0];
            $sumAges = 0;
            $validAges = 0;

            foreach ($allPatientsRows as $ptRow) {
                $gRaw = mb_strtolower(trim((string)($ptRow->gender ?? '')), 'UTF-8');
                if (str_starts_with($gRaw, 'f') || $gRaw === 'mujer') {
                    $porSexo['Femenino']++;
                } elseif (str_starts_with($gRaw, 'm') || $gRaw === 'hombre' || $gRaw === 'varon') {
                    $porSexo['Masculino']++;
                } else {
                    $porSexo['Sin especificar']++;
                }

                $osKey = mb_strtoupper(trim((string)($ptRow->obra_social ?: 'PARTICULAR')), 'UTF-8');
                $porObraSocial[$osKey] = ($porObraSocial[$osKey] ?? 0) + 1;

                if (!empty($ptRow->date_of_birth)) {
                    try {
                        $a = Carbon::parse($ptRow->date_of_birth)->age;
                        if ($a >= 0 && $a <= 115) {
                            $sumAges += $a;
                            $validAges++;
                            $osAgesSum[$osKey] = ($osAgesSum[$osKey] ?? 0) + $a;
                            $osAgesCount[$osKey] = ($osAgesCount[$osKey] ?? 0) + 1;
                            if ($a < 18) $ageBuckets['0-17']++;
                            elseif ($a < 40) $ageBuckets['18-39']++;
                            elseif ($a < 65) $ageBuckets['40-64']++;
                            else $ageBuckets['65+']++;
                        }
                    } catch (\Throwable $e) {}
                }
            }
            arsort($porObraSocial);

            $coberturasDetalle = [];
            foreach ($porObraSocial as $osName => $cnt) {
                $avgOsAge = !empty($osAgesCount[$osName]) ? round($osAgesSum[$osName] / $osAgesCount[$osName], 1) . ' años' : 'S/D';
                $coberturasDetalle[$osName] = ['pacientes' => $cnt, 'edad_promedio' => $avgOsAge];
            }
            $edadPromedio = $validAges > 0 ? round($sumAges / $validAges, 1) . ' años' : 'S/D';

            $listadoPacientes = $allPatientsRows->take(30)->map(function ($p) {
                $edad = $p->date_of_birth ? Carbon::parse($p->date_of_birth)->age . 'a' : 'S/D';
                return '#' . ($p->code ?: $p->id) . ' ' . $p->last_name . ', ' . $p->first_name
                    . ' (DNI ' . ($p->dni ?: 'S/D') . ', ' . $edad . ', ' . mb_strtoupper($p->obra_social ?: 'PARTICULAR', 'UTF-8')
                    . ', Cons:' . $p->visits_count . ', Qx:' . $p->surgeries_count . ')';
            })->values()->toArray();

            // 2. Consultas
            $visitBaseQ = Visit::query();
            if ($filterYear) $visitBaseQ->whereYear('created_at', $filterYear);
            if ($filterMonth) $visitBaseQ->whereMonth('created_at', $filterMonth);
            if ($filterCobertura !== '') {
                $visitBaseQ->whereHas('patient', fn($q) => $q->where('obra_social', 'like', "%{$filterCobertura}%"));
            }

            $totalConsultas = (clone $visitBaseQ)->count();
            $consultasPorMes = (clone $visitBaseQ)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, count(*) as total")
                ->groupBy('ym')
                ->orderByDesc('ym')
                ->limit(18)
                ->pluck('total', 'ym')
                ->toArray();

            $diasNombres = [1 => 'Domingo', 2 => 'Lunes', 3 => 'Martes', 4 => 'Miércoles', 5 => 'Jueves', 6 => 'Viernes', 7 => 'Sábado'];
            $rawByDow = (clone $visitBaseQ)->selectRaw('DAYOFWEEK(created_at) as dow, count(*) as total')->groupBy('dow')->pluck('total', 'dow');
            $consultasPorDiaSemana = [];
            foreach ($diasNombres as $dNum => $dLbl) {
                if (!empty($rawByDow[$dNum])) $consultasPorDiaSemana[$dLbl] = (int)$rawByDow[$dNum];
            }

            $consultasPorHorario = (clone $visitBaseQ)
                ->selectRaw('HOUR(created_at) as hr, count(*) as total')
                ->groupBy('hr')
                ->orderBy('hr')
                ->get()
                ->mapWithKeys(fn($r) => [str_pad((string)$r->hr, 2, '0', STR_PAD_LEFT) . ':00 hs' => (int)$r->total])
                ->toArray();

            // 3. Cirugías (con desglose mensual, pacientes únicos operados y detalle completo)
            $surgQ = PatientSurgery::with(['patient:id,code,first_name,last_name,obra_social', 'doctor:id,name'])
                ->orderByDesc('surgery_date');
            if ($filterYear) $surgQ->whereYear('surgery_date', $filterYear);
            if ($filterMonth) $surgQ->whereMonth('surgery_date', $filterMonth);
            if ($filterCobertura !== '') {
                $surgQ->whereHas('patient', fn($q) => $q->where('obra_social', 'like', "%{$filterCobertura}%"));
            }
            $allSurgeries = $surgQ->get();

            $totalCirugias = $allSurgeries->count();
            $pacientesUnicosOperados = $allSurgeries->pluck('patient_id')->filter()->unique()->count();
            $ojoConteo = ['OD' => 0, 'OI' => 0, 'Sin especificar' => 0];
            $cirugiasPorAnioMes = [];
            $tiposCirugia = [
                'Catarata / Facoemulsificación / LIO' => 0,
                'Inyección Intravítrea / Avastin / Eylea / Ozurdex' => 0,
                'Capsulotomía YAG Láser' => 0,
                'Vitrectomía / Retina / Explante' => 0,
                'Glaucoma / Trabeculectomía / SLT' => 0,
                'Refractiva / LASIK / ICL' => 0,
                'Pterigion / Superficie / Párpados' => 0,
                'Otros Procedimientos' => 0,
            ];

            foreach ($allSurgeries as $sg) {
                $eyeUp = strtoupper(trim((string)($sg->eye ?? '')));
                if ($eyeUp === 'OD') $ojoConteo['OD']++;
                elseif ($eyeUp === 'OI') $ojoConteo['OI']++;
                else $ojoConteo['Sin especificar']++;

                if ($sg->surgery_date) {
                    $ym = Carbon::parse($sg->surgery_date)->format('Y-m');
                    if (!isset($cirugiasPorAnioMes[$ym])) {
                        $cirugiasPorAnioMes[$ym] = ['cirugias' => 0, 'pacientes_ids' => []];
                    }
                    $cirugiasPorAnioMes[$ym]['cirugias']++;
                    $cirugiasPorAnioMes[$ym]['pacientes_ids'][$sg->patient_id] = true;
                }

                $nt = mb_strtolower((string)($sg->notes ?? ''), 'UTF-8');
                if (preg_match('/(catarata|faco|lio|lente intraocular|sn60|panoptix|vivity|toric)/u', $nt)) {
                    $tiposCirugia['Catarata / Facoemulsificación / LIO']++;
                } elseif (preg_match('/(avastin|eylea|eyela|lucenti|ozurdex|faricimab|vabysmo|antiangio|intravit)/u', $nt)) {
                    $tiposCirugia['Inyección Intravítrea / Avastin / Eylea / Ozurdex']++;
                } elseif (preg_match('/(yag|capsulotom)/u', $nt)) {
                    $tiposCirugia['Capsulotomía YAG Láser']++;
                } elseif (preg_match('/(vitre|retina|cerclaje|explante|endolaser|silicon)/u', $nt)) {
                    $tiposCirugia['Vitrectomía / Retina / Explante']++;
                } elseif (preg_match('/(glaucoma|trabecul|trave|valvula|ahmed|slt|iridotom)/u', $nt)) {
                    $tiposCirugia['Glaucoma / Trabeculectomía / SLT']++;
                } elseif (preg_match('/(lasik|prk|icl|refract)/u', $nt)) {
                    $tiposCirugia['Refractiva / LASIK / ICL']++;
                } elseif (preg_match('/(pterigion|chalazion|blefaro|ectropion|entropion)/u', $nt)) {
                    $tiposCirugia['Pterigion / Superficie / Párpados']++;
                } else {
                    $tiposCirugia['Otros Procedimientos']++;
                }
            }
            $tiposCirugia = array_filter($tiposCirugia, fn($v) => $v > 0);
            arsort($tiposCirugia);

            $cirugiasPorMesFormateado = [];
            foreach ($cirugiasPorAnioMes as $ym => $inf) {
                [$y, $m] = array_pad(explode('-', $ym), 2, '01');
                $lbl = ($mesesEs[(int)$m] ?? $m) . ' ' . $y . " ({$ym})";
                $cirugiasPorMesFormateado[$lbl] = $inf['cirugias'] . ' cirugías en ' . count($inf['pacientes_ids']) . ' paciente(s)';
            }

            $queOjoMas = 'Igual cantidad en ambos ojos';
            if ($ojoConteo['OD'] > $ojoConteo['OI']) {
                $queOjoMas = "Se operó más el Ojo Derecho (OD: {$ojoConteo['OD']} vs OI: {$ojoConteo['OI']})";
            } elseif ($ojoConteo['OI'] > $ojoConteo['OD']) {
                $queOjoMas = "Se operó más el Ojo Izquierdo (OI: {$ojoConteo['OI']} vs OD: {$ojoConteo['OD']})";
            }

            // Intervalos entre cirugías
            $intervalsAllDays = [];
            foreach ($allSurgeries->groupBy('patient_id') as $pSurgs) {
                $validSurgs = $pSurgs->filter(fn($s) => !empty($s->surgery_date))->sortBy('surgery_date')->values();
                for ($i = 1; $i < $validSurgs->count(); $i++) {
                    $daysDiff = abs(Carbon::parse($validSurgs[$i]->surgery_date)->diffInDays(Carbon::parse($validSurgs[$i - 1]->surgery_date)));
                    if ($daysDiff > 0 && $daysDiff <= 3650) $intervalsAllDays[] = $daysDiff;
                }
            }
            $avgIntervalGeneral = count($intervalsAllDays) > 0
                ? round(array_sum($intervalsAllDays) / count($intervalsAllDays), 1) . ' días promedio entre cirugías de un mismo paciente'
                : 'Sin intervalos múltiples en el período';

            $listadoCirugias = $allSurgeries->take(25)->map(function ($s) {
                $f = $s->surgery_date ? Carbon::parse($s->surgery_date)->format('d/m/Y') : 'S/F';
                $pName = $s->patient ? ($s->patient->last_name . ', ' . $s->patient->first_name) : 'Paciente';
                return "{$f} | {$pName} | {$s->eye} | " . ($s->notes ?: '-');
            })->values()->toArray();

            // 4. Estudios, Tiempos y Ausentismo
            $estudiosPorTipo = PatientStudy::selectRaw('COALESCE(NULLIF(study_type, ""), "Estudio General") as tipo, count(*) as total')
                ->groupBy('tipo')->orderByDesc('total')->pluck('total', 'tipo')->toArray();

            $completedAssigns = PatientAssignment::where('status', 'completed')->whereNotNull('started_at')->whereNotNull('ended_at')
                ->get(['event_type', 'started_at', 'ended_at']);
            $timeSums = []; $timeCounts = [];
            foreach ($completedAssigns as $as) {
                $m = max(0, Carbon::parse($as->started_at)->diffInMinutes(Carbon::parse($as->ended_at)));
                if ($m <= 360) {
                    $timeSums[$as->event_type] = ($timeSums[$as->event_type] ?? 0) + $m;
                    $timeCounts[$as->event_type] = ($timeCounts[$as->event_type] ?? 0) + 1;
                }
            }
            $tiemposPromedio = [];
            foreach ($timeSums as $et => $sum) {
                $tiemposPromedio[$et] = round($sum / max(1, $timeCounts[$et]), 1) . ' min';
            }

            $totalTurnos = Appointment::count();
            $ausenciasCount = Appointment::where('status', 'no_show')->count();
            $fechasNoConcurridasTop = Appointment::where('status', 'no_show')
                ->selectRaw('date, count(*) as ausentes')->groupBy('date')->orderByDesc('ausentes')->limit(8)->get()
                ->mapWithKeys(fn($r) => [Carbon::parse($r->date)->format('d/m/Y') => (int)$r->ausentes . ' ausencia(s)'])->toArray();

            return [
                'estado' => 'éxito',
                'filtros_aplicados' => [
                    'anio' => $filterYear ?: 'Todos los años',
                    'mes' => $filterMonth ? ($mesesEs[$filterMonth] ?? $filterMonth) : 'Todos los meses',
                    'cobertura' => $filterCobertura ?: 'Todas',
                ],
                'total_pacientes_base_datos' => $allPatientsRows->count(),
                'pacientes_por_sexo' => $porSexo,
                'edad_promedio_general' => $edadPromedio,
                'rangos_etarios' => $ageBuckets,
                'pacientes_y_edad_por_cobertura' => $coberturasDetalle,
                'listado_pacientes' => $listadoPacientes,
                'consultas' => [
                    'total_en_filtro' => $totalConsultas,
                    'por_anio_y_mes' => $consultasPorMes,
                    'por_dia_semana' => $consultasPorDiaSemana,
                    'por_horario' => $consultasPorHorario,
                    'diagnosticos_frecuentes' => $topDiagnosticos,
                ],
                'cirugias' => [
                    'total_cirugias_en_filtro' => $totalCirugias,
                    'pacientes_unicos_operados_en_filtro' => $pacientesUnicosOperados,
                    'por_mes_y_anio' => $cirugiasPorMesFormateado,
                    'por_ojo_OD_vs_OI' => $ojoConteo,
                    'comparativa_ojos' => $queOjoMas,
                    'cantidad_por_tipo_cirugia' => $tiposCirugia,
                    'intervalo_promedio_entre_cirugias' => $avgIntervalGeneral,
                    'detalle_cirugias_registradas' => $listadoCirugias,
                ],
                'estudios_por_tipo' => $estudiosPorTipo,
                'tiempos_promedio_sala' => $tiemposPromedio,
                'ausentismo_turnos' => [
                    'total_turnos' => $totalTurnos,
                    'ausencias_no_show' => $ausenciasCount,
                    'fechas_no_concurridas' => $fechasNoConcurridasTop,
                ],
            ];
        }

        if ($funcName === 'lookup_patient_history') {
            $searchQuery = (string)($args['nombre_paciente'] ?? '');
            $patientResult = $this->findPatientFuzzy($searchQuery);

            if ($patientResult->count() === 1) {
                $p = Patient::with([
                    'visits' => fn($q) => $q->with('doctor')->latest()->take(25),
                    'appointments' => fn($q) => $q->with('doctor')->orderBy('date', 'desc')->take(15),
                    'surgeries' => fn($q) => $q->with('doctor')->orderBy('surgery_date', 'desc'),
                    'studies' => fn($q) => $q->latest(),
                ])->find($patientResult->first()->id);

                $edadStr = $p->date_of_birth ? Carbon::parse($p->date_of_birth)->age . ' años (Nac: ' . Carbon::parse($p->date_of_birth)->format('d/m/Y') . ')' : 'S/D';
                $history = $p->visits->map(fn($v) => $v->created_at->format('d/m/Y') . ' (' . ($v->doctor->name ?? 'Staff') . '): Motivo=' . ($v->motivo_consulta ?: '-') . ' | Diag=' . ($v->diagnostico ?: '-') . ' | PIO=' . ($v->pio ?: '-') . ' | BMC=' . ($v->bmc ?: '-') . ' | OBI=' . ($v->obi ?: '-') . ' | AV Lejos OD=' . ($v->av_od_lejos ?: '-') . '/OI=' . ($v->av_oi_lejos ?: '-') . ' | Trat=' . ($v->tratamiento_oftalmologico ?: '-'))->implode(' || ');
                $cirugias = $p->surgeries->map(fn($s) => ($s->surgery_date ? Carbon::parse($s->surgery_date)->format('d/m/Y') : '-') . " [Ojo {$s->eye}]: " . ($s->notes ?: '-'))->implode(' || ');
                $estudios = $p->studies->map(fn($s) => ($s->study_type ?: 'Estudio') . ' del ' . $s->created_at->format('d/m/Y') . ' Código imagen: ![' . ($s->study_type ?: 'Estudio') . '](' . route('studies.show', $s) . ')')->implode(' || ');

                return [
                    'estado' => 'éxito',
                    'nro_paciente' => '#' . ($p->code ?: $p->id),
                    'nombre' => $p->last_name . ', ' . $p->first_name,
                    'dni' => $p->dni,
                    'edad' => $edadStr,
                    'cobertura' => ($p->obra_social ?: 'Particular') . ($p->plan ? ' ' . $p->plan : ''),
                    'total_consultas' => $p->visits->count(),
                    'consultas' => $history ?: 'Sin consultas.',
                    'total_cirugias' => $p->surgeries->count(),
                    'cirugias' => $cirugias ?: 'Sin cirugías.',
                    'estudios' => $estudios ?: 'Sin estudios.',
                ];
            }

            if ($patientResult->count() > 1) {
                return [
                    'estado' => 'múltiples_coincidencias',
                    'pacientes_encontrados' => $patientResult->map(fn($p) => '#' . ($p->code ?: $p->id) . " {$p->last_name}, {$p->first_name} (DNI {$p->dni})")->values()->toArray(),
                ];
            }

            return ['estado' => 'no_encontrado', 'mensaje' => "No se encontró un paciente con '{$searchQuery}'."];
        }

        if ($funcName === 'check_doctor_agenda') {
            $fecha = !empty($args['fecha']) ? (string)$args['fecha'] : Carbon::today()->format('Y-m-d');
            $turnos = Appointment::with(['patient', 'doctor'])
                ->where('date', $fecha)
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('time', 'asc')
                ->get();

            if ($turnos->isEmpty()) {
                return ['estado' => 'éxito', 'fecha' => $fecha, 'total_turnos' => 0, 'mensaje' => "No hay turnos agendados para {$fecha}."];
            }
            return [
                'estado' => 'éxito',
                'fecha' => $fecha,
                'total_turnos' => $turnos->count(),
                'agenda' => $turnos->map(fn($t) => substr($t->time, 0, 5) . ' hs: ' . ($t->patient ? "{$t->patient->last_name}, {$t->patient->first_name}" : 'Paciente') . ' con ' . ($t->doctor->name ?? 'Staff') . ' (' . ($t->reason ?: 'Consulta') . ')')->toArray(),
            ];
        }

        if ($funcName === 'check_waiting_room') {
            $activePatients = Patient::whereHas('assignments', function ($q) {
                $q->whereDate('created_at', Carbon::today())->whereIn('status', ['in_progress', 'pending']);
            })->with(['assignments' => fn($q) => $q->whereDate('created_at', Carbon::today())->orderBy('id', 'asc')])->get();

            if ($activePatients->isEmpty()) {
                return ['estado' => 'éxito', 'total_activos' => 0, 'mensaje' => 'La sala de espera está vacía en este momento.'];
            }
            $now = Carbon::now();
            return [
                'estado' => 'éxito',
                'total_activos' => $activePatients->count(),
                'pacientes_en_sala' => $activePatients->map(function ($p) use ($now) {
                    $activeEvent = $p->assignments->where('status', 'in_progress')->first();
                    $st = $activeEvent ? $activeEvent->event_type : 'En Espera';
                    $mins = ($activeEvent && $activeEvent->started_at) ? round($activeEvent->started_at->diffInMinutes($now)) . ' min' : '0 min';
                    return "{$p->last_name}, {$p->first_name} -> {$st} ({$mins})";
                })->toArray(),
            ];
        }

        if ($funcName === 'create_patient_visit') {
            $patientResult = $this->findPatientFuzzy((string)($args['nombre_paciente'] ?? ''));
            if ($patientResult->count() === 1) {
                $tp = $patientResult->first();
                Visit::create([
                    'patient_id' => $tp->id,
                    'doctor_id' => $user->id,
                    'motivo_consulta' => $args['motivo_consulta'] ?? 'Consulta',
                    'diagnostico' => $args['diagnostico'] ?? 'S/D',
                    'tratamiento_oftalmologico' => $args['tratamiento'] ?? null,
                ]);
                return ['estado' => 'éxito', 'mensaje' => "Visita clínica guardada correctamente para {$tp->last_name}, {$tp->first_name}."];
            }
            return ['estado' => 'fallo', 'error' => 'Especificá nombre y apellido exacto de un paciente existente para guardar la visita.'];
        }

        if ($funcName === 'schedule_patient_appointment') {
            $patientResult = $this->findPatientFuzzy((string)($args['nombre_paciente'] ?? ''));
            $docQuery = str_replace(' ', '', mb_strtolower((string)($args['doctor_name'] ?? '')));
            $targetDoc = $docQuery !== '' ? User::whereRaw("LOWER(REPLACE(name, ' ', '')) LIKE ?", ["%{$docQuery}%"])->first() : $user;
            if (!$targetDoc) return ['estado' => 'fallo', 'error' => 'No se encontró al profesional indicado.'];
            if ($patientResult->count() !== 1) return ['estado' => 'fallo', 'error' => 'Indicá el nombre exacto de un único paciente registrado.'];

            $fechaDeseada = $args['fecha_deseada'] ?? Carbon::today()->format('Y-m-d');
            $horaDeseada = $args['hora_deseada'] ?? '00:00';
            $isConfirm = filter_var($args['confirm_save'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($isConfirm) {
                Appointment::create([
                    'patient_id' => $patientResult->first()->id,
                    'doctor_id' => $targetDoc->id,
                    'created_by' => $user->id,
                    'date' => $fechaDeseada,
                    'time' => substr($horaDeseada, 0, 5) . ':00',
                    'duration_minutes' => 15,
                    'status' => 'pending',
                    'reason' => 'Turno Agendado Asistente IA',
                ]);
                return ['estado' => 'éxito', 'mensaje' => "Turno agendado para {$patientResult->first()->last_name} el {$fechaDeseada} a las {$horaDeseada} con {$targetDoc->name}."];
            }

            return ['estado' => 'verificacion_agenda', 'disponibilidad' => $this->getNextAvailableSlots($targetDoc->id, $fechaDeseada, $horaDeseada)];
        }

        if ($funcName === 'memorize_information') {
            $info = trim((string)($args['informacion'] ?? ''));
            if ($info !== '') {
                $memoryDir = storage_path('app/ai_memory');
                if (!file_exists($memoryDir)) @mkdir($memoryDir, 0755, true);
                @file_put_contents($memoryDir . '/' . $user->id . '_memory.txt', '- [' . date('d/m/Y H:i') . "] {$info}\n", FILE_APPEND);
            }
            return ['estado' => 'éxito', 'mensaje' => 'Preferencia guardada en la memoria permanente.'];
        }

        return ['estado' => 'éxito'];
    }

    /**
     * Motor analítico SQL directo de respaldo instantáneo cuando Groq alcanza límite de cuota por minuto (429),
     * garantizando respuestas clínicas exactas y cero errores para preguntas frecuentes del consultorio.
     */
    protected function answerDirectlyFromDatabase(string $prompt, User $user, string $topDiagnosticos, array $mesesEs): ?string
    {
        $q = mb_strtolower($prompt, 'UTF-8');

        // Detectar mes y año mencionados en la pregunta (ej: "noviembre", "nov", "2026", "2022")
        $detectedMonth = null;
        foreach ([
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6,
            'julio' => 7, 'agosto' => 8, 'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10,
            'noviembre' => 11, 'nov' => 11, 'diciembre' => 12, 'dic' => 12,
        ] as $mWord => $mNum) {
            if (preg_match('/\b' . $mWord . '\b/u', $q)) {
                $detectedMonth = $mNum;
                break;
            }
        }
        $detectedYear = null;
        if (preg_match('/\b(20\d{2})\b/', $q, $ym)) {
            $detectedYear = (int)$ym[1];
        }

        $stats = $this->executeToolCall('get_clinic_statistics', [
            'anio' => $detectedYear ? (string)$detectedYear : '',
            'mes'  => $detectedMonth ? (string)$detectedMonth : '',
        ], $user, $topDiagnosticos, $mesesEs);

        if (preg_match('/(operar|operad|cirug|quirurg|ojo|faco|avastin|eylea|vitre)/u', $q)) {
            $qx = $stats['cirugias'] ?? [];
            $periodo = ($detectedMonth ? ($mesesEs[$detectedMonth] . ($detectedYear ? " {$detectedYear}" : ' (todos los años)')) : ($detectedYear ? "año {$detectedYear}" : 'toda la base de datos'));
            $lines = [
                "🩺 **Análisis Quirúrgico ({$periodo}):**",
                "- **Total de cirugías registradas:** **{$qx['total_cirugias_en_filtro']}** en **{$qx['pacientes_unicos_operados_en_filtro']} paciente(s)**.",
                "- **Comparativa por Ojo:** {$qx['comparativa_ojos']}.",
            ];
            if (!empty($qx['por_mes_y_anio'])) {
                $mParts = [];
                foreach (array_slice($qx['por_mes_y_anio'], 0, 8, true) as $k => $v) {
                    $mParts[] = "**{$k}**: {$v}";
                }
                $lines[] = "- **Desglose mensual:** " . implode(' · ', $mParts);
            }
            if (!empty($qx['cantidad_por_tipo_cirugia'])) {
                $tParts = [];
                foreach ($qx['cantidad_por_tipo_cirugia'] as $k => $v) {
                    $tParts[] = "{$k}: **{$v}**";
                }
                $lines[] = "- **Tipos de procedimientos:** " . implode(', ', $tParts) . ".";
            }
            if (!empty($qx['detalle_cirugias_registradas'])) {
                $lines[] = "\n**Detalle de cirugías registradas:**\n- " . implode("\n- ", array_slice($qx['detalle_cirugias_registradas'], 0, 15));
            }
            return implode("\n", $lines);
        }

        if (preg_match('/(cuantos pacientes|todos los pacientes|base de datos|nombre|cobertura|obra social|edad|sexo|consulta)/u', $q)) {
            return $this->formatFallbackSummary('get_clinic_statistics', $stats);
        }

        return $this->formatFallbackSummary('get_clinic_statistics', $stats);
    }

    /**
     * Formateador de respaldo limpio en español si el segundo viaje al LLM excede cuota.
     */
    protected function formatFallbackSummary(string $funcName, array $data): string
    {
        if ($funcName === 'get_clinic_statistics') {
            $qx = $data['cirugias'] ?? [];
            $lines = [
                "📊 **Resumen de Base de Datos — Cortalezzi Visión**",
                "- **Pacientes registrados:** **" . ($data['total_pacientes_base_datos'] ?? 0) . "** (Edad promedio: " . ($data['edad_promedio_general'] ?? 'S/D') . ")",
                "- **Consultas registradas:** **" . ($data['consultas']['total_en_filtro'] ?? 0) . "**",
                "- **Cirugías registradas:** **" . ($qx['total_cirugias_en_filtro'] ?? 0) . "** (en **" . ($qx['pacientes_unicos_operados_en_filtro'] ?? 0) . "** pacientes) — " . ($qx['comparativa_ojos'] ?? ''),
            ];
            if (!empty($data['pacientes_y_edad_por_cobertura'])) {
                $osParts = [];
                foreach ($data['pacientes_y_edad_por_cobertura'] as $os => $inf) {
                    $osParts[] = "{$os}: **{$inf['pacientes']}** (edad prom. {$inf['edad_promedio']})";
                }
                $lines[] = "- **Por cobertura:** " . implode(' · ', $osParts);
            }
            if (!empty($qx['por_mes_y_anio'])) {
                $mParts = [];
                foreach (array_slice($qx['por_mes_y_anio'], 0, 6, true) as $k => $v) {
                    $mParts[] = "{$k}: {$v}";
                }
                $lines[] = "- **Cirugías por mes:** " . implode(' | ', $mParts);
            }
            if (!empty($data['listado_pacientes'])) {
                $lines[] = "\n**Nómina de pacientes:**\n- " . implode("\n- ", array_slice($data['listado_pacientes'], 0, 20));
            }
            return implode("\n", $lines);
        }
        return "Consulta procesada correctamente.";
    }

    // --- HELPER FUNCTIONS PARA AGENDA INTELIGENTE ---
    private function getNextAvailableSlots($doctorId, $requestedDateStr, $requestedTimeStr)
    {
        try {
            $date = Carbon::parse($requestedDateStr);
        } catch (\Exception $e) {
            $date = Carbon::today();
        }

        $schedules = DoctorSchedule::where('doctor_id', $doctorId)->get();
        if ($schedules->isEmpty()) {
            return "El profesional no tiene días laborables configurados aún en Crear Agenda.";
        }

        $scheduleForDay = $schedules->firstWhere('day_of_week', $date->dayOfWeekIso);
        if ($scheduleForDay) {
            $slots = $this->generateSlotsForDay($doctorId, $date, $scheduleForDay);
            $cleanRequestedTimeStr = substr($requestedTimeStr, 0, 5);

            if ($cleanRequestedTimeStr !== '00:00' && $cleanRequestedTimeStr !== 'Cualq') {
                $slotExists = array_search($cleanRequestedTimeStr, array_column($slots, 'time')) !== false;
                if ($slotExists) {
                    return "DISPONIBLE: Atiende el {$date->format('Y-m-d')} y tiene libre a las {$cleanRequestedTimeStr}.";
                }
                $sugerencias = implode(', ', array_slice(array_column($slots, 'time'), 0, 4));
                return "OCUPADO a las {$cleanRequestedTimeStr}. Horarios libres ese día: {$sugerencias}";
            }
            $sugerencias = implode(', ', array_slice(array_column($slots, 'time'), 0, 4));
            return "DISPONIBLE ese día en los horarios: {$sugerencias}.";
        }

        $suggestions = [];
        $checkDate = (clone $date)->addDay();
        $loops = 0;
        while (count($suggestions) < 3 && $loops < 30) {
            $loops++;
            $sched = $schedules->firstWhere('day_of_week', $checkDate->dayOfWeekIso);
            if ($sched) {
                $slots = $this->generateSlotsForDay($doctorId, $checkDate, $sched);
                if (count($slots) > 0) {
                    $suggestions[] = $checkDate->format('Y-m-d') . ' a las ' . $slots[0]['time'];
                }
            }
            $checkDate->addDay();
        }
        return "Ese día no atiende. Próximos turnos libres: " . implode(' | ', $suggestions);
    }

    private function generateSlotsForDay($doctorId, Carbon $date, $schedule)
    {
        $slots = [];
        $startTime = Carbon::parse($date->format('Y-m-d') . ' ' . $schedule->start_time);
        $endTime = Carbon::parse($date->format('Y-m-d') . ' ' . $schedule->end_time);
        $duration = $schedule->slot_duration_minutes > 0 ? $schedule->slot_duration_minutes : 15;

        $busyTimes = Appointment::where('doctor_id', $doctorId)
            ->where('date', $date->format('Y-m-d'))
            ->whereIn('status', ['pending', 'confirmed'])
            ->pluck('time')
            ->map(fn($t) => substr($t, 0, 5))
            ->toArray();

        $now = Carbon::now('America/Argentina/Buenos_Aires');
        while ($startTime < $endTime) {
            $timeString = $startTime->format('H:i');
            $isValid = !($date->isSameDay($now) && $startTime < $now);
            if ($isValid && !in_array($timeString, $busyTimes)) {
                $slots[] = ['time' => $timeString];
            }
            $startTime->addMinutes($duration);
        }
        return $slots;
    }

    private function findPatientFuzzy($searchQuery)
    {
        $searchQueryOriginal = mb_strtolower(trim($searchQuery), 'UTF-8');
        if ($searchQueryOriginal === '') return collect();
        $searchQueryClean = str_replace(' ', '', $searchQueryOriginal);
        $dniSearch = preg_replace('/\D/', '', $searchQueryClean);

        return Patient::all()->filter(function ($p) use ($searchQueryClean, $searchQueryOriginal, $dniSearch) {
            if (!empty($p->dni) && strlen($dniSearch) >= 5 && str_contains((string)$p->dni, $dniSearch)) {
                return true;
            }
            $fullName1 = str_replace(' ', '', mb_strtolower($p->first_name . $p->last_name, 'UTF-8'));
            $fullName2 = str_replace(' ', '', mb_strtolower($p->last_name . $p->first_name, 'UTF-8'));
            if (str_contains($fullName1, $searchQueryClean) || str_contains($fullName2, $searchQueryClean)) {
                return true;
            }
            foreach (explode(' ', $searchQueryOriginal) as $piece) {
                if (mb_strlen($piece) > 3) {
                    if (str_contains($fullName1, $piece)) return true;
                    if (levenshtein($piece, mb_strtolower((string)$p->last_name, 'UTF-8')) <= 2) return true;
                }
            }
            return false;
        })->values();
    }
}
