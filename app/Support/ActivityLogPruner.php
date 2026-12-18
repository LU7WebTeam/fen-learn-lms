<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

class ActivityLogPruner
{
    private const LEARNER_COURSE_RETENTION_DAYS = 180;

    public function pruneFromSettings(?int $overrideDays = null, ?bool $overrideArchive = null): array
    {
        $retentionDays = $overrideDays ?? (int) Setting::get('activity_log_retention_days', '180');
        $retentionUnit = (string) Setting::get('activity_log_retention_unit', 'days');
        $archiveBeforePrune = $overrideArchive ?? (Setting::get('activity_log_archive_before_prune', '0') === '1');

        if ($retentionDays < 1) {
            $retentionDays = 1;
        }

        $now = Carbon::now();
        $cutoff = $retentionUnit === 'months'
            ? $now->copy()->subMonths($retentionDays)
            : $now->copy()->subDays($retentionDays);
        $learnerCourseCutoff = $now->copy()->subDays(self::LEARNER_COURSE_RETENTION_DAYS);

        $adminQuery = Activity::query()
            ->where('log_name', 'admin')
            ->where('created_at', '<', $cutoff);
        $learnerCourseQuery = Activity::query()
            ->where('log_name', 'learner_course')
            ->where('created_at', '<', $learnerCourseCutoff);

        $adminCount = (clone $adminQuery)->count();
        $archivePath = null;

        // Learner activity is never copied into an archive. Archives are an
        // additional data copy and need a separately approved retention policy.
        if ($adminCount > 0 && $archiveBeforePrune) {
            $rows = (clone $adminQuery)
                ->orderBy('id')
                ->get()
                ->map(fn (Activity $activity) => [
                    'id' => $activity->id,
                    'log_name' => $activity->log_name,
                    'description' => $activity->description,
                    'event' => $activity->event,
                    'subject_type' => $activity->subject_type,
                    'subject_id' => $activity->subject_id,
                    'causer_type' => $activity->causer_type,
                    'causer_id' => $activity->causer_id,
                    'properties' => $activity->properties?->toArray() ?? [],
                    'created_at' => $activity->created_at?->toIso8601String(),
                ])
                ->all();

            $archivePath = 'activity-log-archives/admin-activity-archive-'.now()->format('Ymd_His').'.json';

            Storage::disk('local')->put($archivePath, json_encode([
                'exported_at' => now()->toIso8601String(),
                'retention_days' => $retentionDays,
                'count' => count($rows),
                'data' => $rows,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $deletedCount = $adminQuery->delete() + $learnerCourseQuery->delete();

        return [
            'retention_days' => $retentionDays,
            'retention_unit' => $retentionUnit,
            'cutoff' => $cutoff->toIso8601String(),
            'learner_course_retention_days' => self::LEARNER_COURSE_RETENTION_DAYS,
            'learner_course_cutoff' => $learnerCourseCutoff->toIso8601String(),
            'deleted_count' => $deletedCount,
            'archive_path' => $archivePath,
        ];
    }
}
