<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PatientPrescriptionController extends Controller
{
    /**
     * Store a newly registered prescription (from RCTA or clinical indication).
     */
    public function store(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'prescription_date' => 'required|date',
            'prescription_type' => 'required|string|max:60',
            'medications' => 'nullable|string',
            'diagnosis' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'platform' => 'nullable|string|max:40',
            'external_code' => 'nullable|string|max:120',
            'external_url' => 'nullable|url|max:500',
            'doctor_id' => 'nullable|exists:users,id',
            'prescription_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:20480',
        ]);

        $filePath = null;
        $fileType = null;
        $originalName = null;

        if ($request->hasFile('prescription_file')) {
            $file = $request->file('prescription_file');
            $filePath = $file->store("patients/{$patient->id}/prescriptions", 'public');
            $fileType = strtolower($file->getClientOriginalExtension());
            $originalName = $file->getClientOriginalName();
        }

        $medicationsText = trim((string)($validated['medications'] ?? ''));
        if ($medicationsText === '') {
            if ($originalName) {
                $medicationsText = 'Receta adjunta (' . $originalName . ')';
            } elseif (!empty($validated['external_url'])) {
                $medicationsText = 'Receta emitida en RCTA (Ver enlace adjunto)';
            } else {
                return back()
                    ->withInput()
                    ->with('active_tab', 'recetas')
                    ->with('error', 'Adjunte el PDF de RCTA, pegue el link de la receta o escriba la medicación indicada.');
            }
        }

        PatientPrescription::create([
            'patient_id' => $patient->id,
            'doctor_id' => $validated['doctor_id'] ?? Auth::id(),
            'prescription_date' => $validated['prescription_date'],
            'prescription_type' => $validated['prescription_type'],
            'medications' => $medicationsText,
            'diagnosis' => !empty($validated['diagnosis']) ? trim($validated['diagnosis']) : null,
            'notes' => !empty($validated['notes']) ? trim($validated['notes']) : null,
            'platform' => $validated['platform'] ?? 'RCTA',
            'external_code' => !empty($validated['external_code']) ? trim($validated['external_code']) : null,
            'external_url' => !empty($validated['external_url']) ? trim($validated['external_url']) : null,
            'file_path' => $filePath,
            'file_type' => $fileType,
            'original_name' => $originalName,
        ]);

        return redirect()
            ->route('patients.show', ['patient' => $patient, 'tab' => 'recetas'])
            ->with('active_tab', 'recetas')
            ->with('success', 'Receta digital registrada en la Historia Clínica del paciente.');
    }

    /**
     * Resolve local physical file path for a prescription attachment.
     */
    protected function resolveLocalPath(PatientPrescription $prescription): ?string
    {
        if (empty($prescription->file_path)) {
            return null;
        }

        if (Storage::disk('public')->exists($prescription->file_path)) {
            return Storage::disk('public')->path($prescription->file_path);
        }

        $alt = public_path('storage/' . $prescription->file_path);
        if (file_exists($alt) && is_file($alt)) {
            return $alt;
        }

        return null;
    }

    /**
     * View the attached prescription file inline in the browser.
     */
    public function show(PatientPrescription $patientPrescription)
    {
        $localPath = $this->resolveLocalPath($patientPrescription);
        if ($localPath) {
            $mime = @mime_content_type($localPath) ?: 'application/pdf';
            return response()->file($localPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . addslashes($patientPrescription->original_name ?? basename($patientPrescription->file_path)) . '"',
            ]);
        }

        abort(404, 'Archivo de receta no encontrado.');
    }

    /**
     * Download the attached prescription file.
     */
    public function download(PatientPrescription $patientPrescription)
    {
        $localPath = $this->resolveLocalPath($patientPrescription);
        if ($localPath) {
            return response()->download($localPath, $patientPrescription->original_name ?: basename($localPath));
        }

        abort(404, 'Archivo de receta no encontrado.');
    }

    /**
     * Delete a prescription record and its attached file if present.
     */
    public function destroy(PatientPrescription $patientPrescription)
    {
        if ($patientPrescription->file_path) {
            if (Storage::disk('public')->exists($patientPrescription->file_path)) {
                Storage::disk('public')->delete($patientPrescription->file_path);
            }
            $altPath = public_path('storage/' . $patientPrescription->file_path);
            if (file_exists($altPath)) {
                @unlink($altPath);
            }
        }

        $patientPrescription->delete();

        return back()
            ->with('active_tab', 'recetas')
            ->with('success', 'Receta eliminada del historial del paciente.');
    }
}

