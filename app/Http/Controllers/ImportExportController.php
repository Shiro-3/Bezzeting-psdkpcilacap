<?php

namespace App\Http\Controllers;

use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    public function __construct(private readonly ExcelImportService $importService)
    {
    }

    public function index(Request $request): View
    {
        return view('import.index', [
            'entities' => ExcelImportService::ENTITIES,
            'preview' => $request->session()->get('import_preview'),
            'result' => $request->session()->get('import_result'),
        ]);
    }

    public function downloadTemplate(string $entity): StreamedResponse
    {
        return $this->importService->downloadTemplate($entity);
    }

    public function preview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entity' => ['required', Rule::in(array_keys(ExcelImportService::ENTITIES))],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $preview = $this->importService->preview($validated['entity'], $request->file('file'));
        $request->session()->put('import_preview', $preview);
        $request->session()->forget('import_result');

        return redirect()->route('import.index')
            ->with('info', "Preview file selesai: {$preview['valid_count']} baris valid, {$preview['error_count']} baris bermasalah.");
    }

    public function commit(Request $request): RedirectResponse
    {
        $preview = $request->session()->get('import_preview');
        if (! $preview || empty($preview['rows'])) {
            return redirect()->route('import.index')
                ->withErrors(['file' => 'Tidak ada data preview yang siap disimpan. Unggah file terlebih dahulu.']);
        }

        if (! empty($preview['header_errors'])) {
            return redirect()->route('import.index')
                ->withErrors(['file' => 'Header file tidak sesuai. Perbaiki file lalu preview ulang.']);
        }

        $result = $this->importService->commit($preview['entity'], $preview['rows']);
        $request->session()->forget('import_preview');
        $request->session()->put('import_result', $result);

        return redirect()->route('import.index')
            ->with('success', "Proses impor selesai: {$result['success_count']} baris berhasil, {$result['failed_count']} gagal.");
    }

    public function cancelPreview(Request $request): RedirectResponse
    {
        $request->session()->forget(['import_preview', 'import_result']);

        return redirect()->route('import.index');
    }
}
