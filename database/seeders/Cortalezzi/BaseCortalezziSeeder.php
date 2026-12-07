<?php

namespace Database\Seeders\Cortalezzi;

use Illuminate\Database\Seeder;

abstract class BaseCortalezziSeeder extends Seeder
{
    /**
     * Stream a bundled gzipped JSON-lines data file in chunks (low memory, no legacy DB needed).
     *
     * @param  callable(array<int, array<string, mixed>>): void  $callback
     */
    protected function readDataChunks(string $filename, int $chunkSize, callable $callback): int
    {
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $filename;

        if (!is_file($path)) {
            throw new \RuntimeException(
                "Archivo de datos no encontrado: {$path}. Ejecutá `php artisan cortalezzi:export` en entorno local primero."
            );
        }

        $gz = gzopen($path, 'rb');
        if ($gz === false) {
            throw new \RuntimeException("No se pudo abrir el archivo de datos: {$path}");
        }

        $batch = [];
        $total = 0;

        try {
            while (!gzeof($gz)) {
                $line = gzgets($gz);
                if ($line === false) {
                    break;
                }

                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $decoded = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                $batch[] = $decoded;
                $total++;

                if (count($batch) >= $chunkSize) {
                    $callback($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                $callback($batch);
            }
        } finally {
            gzclose($gz);
        }

        return $total;
    }

    protected function logInfo(string $message): void
    {
        if ($this->command) {
            $this->command->info($message);
        }
    }
}
