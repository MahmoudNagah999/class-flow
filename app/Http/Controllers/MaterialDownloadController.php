<?php

namespace App\Http\Controllers;

use App\Enums\MaterialType;
use App\Models\Material;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialDownloadController extends Controller
{
    public function __invoke(Material $material): StreamedResponse
    {
        abort_unless(
            $material->type === MaterialType::File,
            404,
            'This material does not contain an uploaded file.',
        );
        abort_if(blank($material->file_path), 404);

        abort_unless(
            Storage::disk('materials')->exists($material->file_path),
            404,
        );

        return Storage::disk('materials')->download(
            $material->file_path,
            basename($material->file_path),
        );
    }
}
