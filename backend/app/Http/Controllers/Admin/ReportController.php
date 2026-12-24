<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\ReportRequest;
use App\Http\Resources\ReportResource;
use App\Jobs\GenerateReport;
use App\Models\ReportExport;
use App\Support\Audit;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = ReportExport::query()->with('user')->latest('id');

        if (! $request->user()->hasRole(Role::SuperAdmin->value)) {
            $query->where('user_id', $request->user()->id);
        }

        return ReportResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function store(ReportRequest $request): JsonResponse
    {
        $report = DB::transaction(function () use ($request) {
            $filters = array_filter($request->safe()->only(['from', 'to']));

            $report = new ReportExport(['type' => $request->validated('type'), 'filters' => $filters]);
            $report->user()->associate($request->user());
            $report->save();

            $details = $filters;
            $details['type'] = $report->type->value;
            Audit::record('report.requested', $report, $details);

            return $report;
        });

        GenerateReport::dispatch($report->id);

        $report->refresh()->load('user');

        return (new ReportResource($report))->response()->setStatusCode(202);
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'The report is not ready yet.', 'code' => 'conflict'])])]
    public function download(ReportExport $report): StreamedResponse
    {
        Gate::authorize('download', $report);

        $disk = Storage::disk('local');

        if ($report->status !== ReportStatus::Completed || $report->path === null || ! $disk->exists($report->path)) {
            abort(409, 'The report is not ready yet.');
        }

        $filename = $report->type->value.'-report-'.$report->id.'.csv';

        return $disk->download($report->path, $filename, ['Content-Type' => 'text/csv']);
    }
}
