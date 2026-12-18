<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\ActivityLogPruner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLogPrunerRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function migrateFreshUsing(): array
    {
        return [
            '--realpath' => true,
            '--path' => array_values(array_filter(glob(database_path('migrations/*.php')),
                fn ($path) => ! str_contains($path, 'seed_initial_production_data'))),
        ];
    }

    public function test_old_learner_activity_is_pruned_after_180_days_without_archiving_it(): void
    {
        Storage::fake('local');
        Setting::set('activity_log_retention_days', '365');
        Setting::set('activity_log_retention_unit', 'days');
        Setting::set('activity_log_archive_before_prune', '1');

        $oldAdmin = $this->makeActivity('admin', 'old admin audit', now()->subDays(366));
        $oldLearner = $this->makeActivity('learner_course', 'old learner activity', now()->subDays(181));
        $recentLearner = $this->makeActivity('learner_course', 'recent learner activity', now()->subDays(179));
        $otherLog = $this->makeActivity('system', 'unrelated log', now()->subDays(400));

        $summary = app(ActivityLogPruner::class)->pruneFromSettings();

        $this->assertSame(2, $summary['deleted_count']);
        $this->assertSame(180, $summary['learner_course_retention_days']);
        $this->assertDatabaseMissing('activity_log', ['id' => $oldAdmin->id]);
        $this->assertDatabaseMissing('activity_log', ['id' => $oldLearner->id]);
        $this->assertDatabaseHas('activity_log', ['id' => $recentLearner->id]);
        $this->assertDatabaseHas('activity_log', ['id' => $otherLog->id]);

        Storage::disk('local')->assertExists($summary['archive_path']);
        $archive = json_decode(Storage::disk('local')->get($summary['archive_path']), true);
        $archivedDescriptions = collect($archive['data'])->pluck('description')->all();
        $this->assertContains('old admin audit', $archivedDescriptions);
        $this->assertNotContains('old learner activity', $archivedDescriptions);
    }

    private function makeActivity(string $logName, string $description, $createdAt): \Spatie\Activitylog\Models\Activity
    {
        return \Spatie\Activitylog\Models\Activity::query()->create([
            'log_name' => $logName,
            'description' => $description,
            'event' => 'created',
            'subject_type' => null,
            'subject_id' => null,
            'causer_type' => null,
            'causer_id' => null,
            'properties' => [],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
