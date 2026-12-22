<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, string $type, ReportService $service): Response
    {
        abort_if(! array_key_exists($type, ReportService::TYPES), 404);

        $filters = $this->filters($request);
        $perPage = $this->perPage($request);
        $paginator = $service->build($type, $filters, $perPage)->withQueryString();
        $meta = ReportService::TYPES[$type];

        return Inertia::render('reports/index', [
            'type' => $type,
            'label' => $meta['label'],
            'columns' => $meta['columns'],
            'rows' => $paginator,
            'filters' => $filters + ['per_page' => $perPage],
            'reportTypes' => collect(ReportService::TYPES)->map(fn ($item, $key) => ['value' => $key, 'label' => $item['label']])->values(),
            'canExport' => $request->user()->allows('export_reports'),
        ]);
    }

    public function export(Request $request, string $type, ReportService $service): BinaryFileResponse|RedirectResponse
    {
        abort_if(! array_key_exists($type, ReportService::TYPES), 404);
        abort_unless($request->user()->allows('export_reports'), 403);

        $data = $service->export($type, $this->filters($request));

        return Excel::download(
            new ArrayExport($data['headings'], $data['rows']),
            'report-'.$type.'_'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * @return array{search: string, start: ?string, end: ?string, sort: string, direction: string}
     */
    private function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->string('search')),
            'start' => $request->date('start')?->toDateString(),
            'end' => $request->date('end')?->toDateString(),
            'sort' => $request->string('sort')->toString() ?: 'name',
            'direction' => $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc',
        ];
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
