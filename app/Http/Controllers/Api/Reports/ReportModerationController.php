<?php

namespace App\Http\Controllers\Api\Reports;

use App\Enums\ReportStatus;
use App\Exceptions\BusinessRule;
use App\Http\Requests\Api\Reports\ReportReviewRequest;
use App\Http\Resources\ReportResource;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\User;
use App\Notifications\WasiokEvent;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ReportModerationController
{
    public function inbox(): AnonymousResourceCollection
    {
        return ReportResource::collection(Report::query()->whereIn('status', [ReportStatus::Pending, ReportStatus::InReview])
            ->orderBy('id')->paginate());
    }

    public function review(ReportReviewRequest $request, Report $report): ReportResource
    {
        $updated = DB::transaction(function () use ($request, $report): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            if (in_array($locked->status, [ReportStatus::Resolved, ReportStatus::Dismissed], true)) {
                throw new BusinessRule('REPORT_CLOSED', 'El reporte ya está cerrado.');
            }

            $locked->update([
                ...$request->validated(), 'handled_by' => $request->user()->id, 'handled_at' => now(),
            ]);

            AuditLog::record($request->user(), $locked, 'report.reviewed');
            if ($locked->reporter_id) {
                User::query()->find($locked->reporter_id)?->notify(new WasiokEvent('report.updated', 'Se actualizó el estado de tu reporte.', $locked->id));
            }

            return $locked;
        }, 3);

        return new ReportResource($updated);
    }
}
