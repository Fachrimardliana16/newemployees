<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function __invoke(EmployeeDocument $document): StreamedResponse
    {
        $user = Auth::user();

        $allowed = PanelContext::allows($user, 'view_any_employee_document', 'view_employee_document')
            || EmployeeResolver::for($user)?->id === $document->employee_id;

        abort_unless($allowed, 404);

        foreach (['public', 'local'] as $disk) {
            if ($document->file_path && Storage::disk($disk)->exists($document->file_path)) {
                return Storage::disk($disk)->download(
                    $document->file_path,
                    $document->document_name ?: basename($document->file_path)
                );
            }
        }

        abort(404);
    }
}
