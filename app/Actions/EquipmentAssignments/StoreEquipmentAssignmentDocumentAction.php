<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\EquipmentAssignment;
use App\Models\EquipmentAssignmentDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\Support\Str;
use Throwable;

class StoreEquipmentAssignmentDocumentAction
{
    public function execute(
        EquipmentAssignment $assignment,
        string $type,
        UploadedFile $file,
        ?int $uploadedBy
    ): EquipmentAssignmentDocument {
        if (! in_array($type, ['delivery', 'return'], true)) {
            throw ValidationException::withMessages([
                'type' => 'El tipo de acta no es válido.',
            ]);
        }

        if ($type === 'return' && $assignment->returned_at === null) {
            throw ValidationException::withMessages([
                'type' => 'Registra la devolución antes de adjuntar su acta.',
            ]);
        }

        $disk = Storage::disk('local');
        $previousDocument = $assignment->documents()->where('type', $type)->first();
        $path = $file->store("equipment-assignment-documents/{$assignment->getKey()}", 'local');

        if (! is_string($path)) {
            throw new RuntimeException('No se pudo guardar el archivo PDF de la asignación.');
        }

        try {
            $document = DB::transaction(fn () => $assignment->documents()->updateOrCreate(
                ['type' => $type],
                [
                    'storage_path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'uploaded_by' => $uploadedBy,
                    'is_current' => true,
                ],
            ));
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        if ($previousDocument && $previousDocument->storage_path !== $path) {
            $disk->delete($previousDocument->storage_path);
        }

        return $document;
    }
}
