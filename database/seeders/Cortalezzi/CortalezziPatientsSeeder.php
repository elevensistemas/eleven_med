<!--  --><?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Support\Facades\DB;

class CortalezziPatientsSeeder extends BaseCortalezziSeeder
{
    public function run(): void
    {
        $count = $this->readDataChunks('patients.jsonl.gz', 500, function (array $batch) {
            DB::table('patients')->upsert(
                $batch,
                ['id'],
                [
                    'first_name',
                    'last_name',
                    'dni',
                    'date_of_birth',
                    'obra_social',
                    'plan',
                    'affiliate_number',
                    'iva_condition',
                    'prepaga',
                    'email',
                    'phone',
                    'address',
                    'code',
                    'profession',
                    'recommendation',
                    'medical_notes',
                    'nro_siniestro',
                    'director_id',
                    'external_file_path',
                    'updated_at',
                ]
            );
        });

        $this->logInfo("CortalezziPatientsSeeder: {$count} pacientes cargados.");
    }
}
