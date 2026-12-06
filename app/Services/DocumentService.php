<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const MAX_FILE_SIZE_KB = 10240; // 10 MB

    public function __construct(
        protected AuditService $auditService
    ) {}

    public function store(
        UploadedFile $file,
        Model $subject,
        User $uploader,
        string $category = 'supporting_document',
        ?string $remarks = null
    ): Document {
        $directory = 'documents/'.Str::snake(class_basename($subject)).'/'.now()->format('Y/m');
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString().($extension ? '.'.$extension : '');

        $storedPath = $file->storeAs($directory, $filename, 'local');

        $document = Document::create([
            'documentable_type' => $subject::class,
            'documentable_id' => $subject->getKey(),
            'document_category' => $category,
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?? 0,
            'uploaded_by_user_id' => $uploader->id,
            'remarks' => $remarks,
        ]);

        $this->auditService->log('document.uploaded', $document, null, [
            'original_name' => $document->original_name,
            'category' => $category,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
        ], $uploader);

        return $document;
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->stored_path), 404, 'Document file not found.');

        return Storage::disk('local')->download($document->stored_path, $document->original_name);
    }
}
