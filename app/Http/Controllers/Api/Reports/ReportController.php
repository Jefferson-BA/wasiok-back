<?php

namespace App\Http\Controllers\Api\Reports;

use App\Enums\ReportStatus;
use App\Http\Requests\Api\Reports\ReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Listing;
use App\Models\Report;
use App\Notifications\WasiokEvent;
use App\Services\Listings\ListingCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ReportController
{
    public function store(ReportRequest $request, Listing $listing, ListingCatalog $catalog): ReportResource
    {
        $catalog->visible()->findOrFail($listing->id);

        $report = DB::transaction(function () use ($request, $listing): Report {
            $report = $listing->reports()->create([
                ...$request->validated(), 'reporter_id' => $request->user()->id, 'status' => ReportStatus::Pending,
            ]);
            $request->user()->notify(new WasiokEvent('report.received', 'Recibimos tu reporte.', $report->id));

            return $report;
        });

        return new ReportResource($report);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return ReportResource::collection(Report::query()->where('reporter_id', $request->user()->id)->orderByDesc('id')->paginate());
    }
}
