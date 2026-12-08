<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\StudentSurveyResultSnapshot;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\TestCase;

class TestScoreReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_staff_see_latest_scores_and_can_filter_or_export_them(): void
    {
        $this->seed(RoleSeeder::class);
        $psychologist = $this->user(Role::ADMINISTRATION, 'Психолог');
        $student = $this->user(Role::STUDENT, 'Студент');
        $profile = StudentProfile::query()->create([
            'user_id' => $student->id,
            'full_name' => 'Тестовый студент',
            'iin' => '123456789012',
            'group_name' => 'IS-101',
        ]);

        $this->snapshot($profile, 'temperament_formula', 3);
        $this->snapshot($profile, 'temperament_formula', 8);
        $this->snapshot($profile, 'hads', 5);
        $this->snapshot($profile, 'temperament_formula', 11, '999999999999');

        $this->actingAs($psychologist)
            ->get(route('reports.test-scores.index', ['q' => '123456789012', 'test' => 'temperament_formula']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/TestScores')
                ->has('snapshots.data', 1)
                ->where('snapshots.data.0.student_name', 'Тестовый студент')
                ->where('snapshots.data.0.metrics.0.score', 8)
                ->where('snapshots.data.0.test', 'Формула темперамента')
                ->where('snapshots.data.0.completed_tests', 2)
                ->where('snapshots.total', 1)
                ->where('studentCount', 1)
                ->where('testCount', 9)
                ->missing('snapshots.data.0.status')
                ->missing('snapshots.data.0.metrics.0.maximum')
                ->missing('snapshots.data.0.metrics.0.share')
            );

        $this->actingAs($psychologist)
            ->get(route('reports.test-scores.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('snapshots.data', 2)
                ->where('snapshots.total', 2)
                ->where('studentCount', 1));

        $csv = $this->actingAs($psychologist)
            ->get(route('reports.test-scores.export', ['test' => 'temperament_formula']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Тестовый студент', $csv);
        $this->assertStringContainsString('Формула темперамента', $csv);
        $this->assertStringContainsString(';8;', $csv);
        $this->assertStringNotContainsString('Максимум', $csv);
        $this->assertStringNotContainsString('Статус', $csv);
        $this->assertStringNotContainsString('Доля', $csv);
        $this->assertStringNotContainsString(';3;', $csv);
        $this->assertStringNotContainsString('999999999999', $csv);

        $xlsx = $this->actingAs($psychologist)
            ->get(route('reports.test-scores.xlsx', ['test' => 'temperament_formula']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->streamedContent();

        $file = tempnam(sys_get_temp_dir(), 'test-scores-');
        file_put_contents($file, $xlsx);
        try {
            $reader = new XlsxReader();
            $reader->open($file);
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
                }
            }
            $reader->close();
        } finally {
            unlink($file);
        }

        $this->assertSame(['ФИО', 'ИИН', 'Факультет', 'Группа', 'Тест', 'Шкала', 'Балл', 'Обновлено'], $rows[0]);
        $this->assertSame('Тестовый студент', $rows[1][0]);
        $this->assertSame('123456789012', $rows[1][1]);
        $this->assertSame(8, $rows[1][6]);
        $this->assertCount(2, $rows);
    }

    public function test_report_and_export_require_psychological_access(): void
    {
        $this->seed(RoleSeeder::class);
        $student = $this->user(Role::STUDENT, 'Студент');
        $registrar = $this->user(Role::ADMINISTRATION, 'Офис регистратора');
        $dit = $this->user(Role::ADMINISTRATOR_DIT, 'Администратор ДИТ');

        foreach ([$student, $registrar] as $user) {
            $this->actingAs($user)->get(route('reports.test-scores.index'))->assertForbidden();
            $this->actingAs($user)->get(route('reports.test-scores.export'))->assertForbidden();
            $this->actingAs($user)->get(route('reports.test-scores.xlsx'))->assertForbidden();
        }

        $this->actingAs($dit)->get(route('reports.test-scores.index'))->assertOk();
    }

    public function test_report_counts_scales_separately_from_tests(): void
    {
        $this->seed(RoleSeeder::class);
        $psychologist = $this->user(Role::ADMINISTRATION, 'Психолог');
        $student = $this->user(Role::STUDENT, 'Студент');
        $profile = StudentProfile::query()->create([
            'user_id' => $student->id,
            'full_name' => 'Scale count student',
            'iin' => '123456789012',
        ]);

        $this->snapshot($profile, 'hads', 99);
        foreach (['self_esteem' => 1, 'adaptation' => 2, 'hads' => 2, 'loneliness' => 1,
            'stress' => 1, 'temperament_formula' => 4, 'five_traits' => 5] as $key => $count) {
            $snapshot = $this->snapshot($profile, $key, 0);
            $snapshot->update(['metrics' => array_map(
                fn (int $index): array => ['label' => 'Scale '.$index, 'score' => 0],
                range(1, $count),
            )]);
        }
        $this->snapshot($profile, 'sl19', 1)->update(['status' => 'incomplete']);
        $this->snapshot($profile, 'hads', 99, '999999999999');
        $this->snapshot($profile, 'unknown_test', 99);

        $this->actingAs($psychologist)
            ->get(route('reports.test-scores.index', ['q' => $profile->iin]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('snapshots.total', 7)
                ->where('scaleCount', 16)
                ->where('studentCount', 1)
                ->where('snapshots.data.0.completed_tests', 7)
                ->where('snapshots.data.0.completed_scales', 16));

        $this->get(route('reports.test-scores.index', ['q' => $profile->iin, 'test' => 'hads']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('snapshots.total', 1)
                ->where('scaleCount', 2)
                ->where('snapshots.data.0.completed_tests', 7)
                ->where('snapshots.data.0.completed_scales', 16));
    }

    public function test_report_paginates_results_and_keeps_filters_and_counts(): void
    {
        $this->seed(RoleSeeder::class);
        $psychologist = $this->user(Role::ADMINISTRATION, 'Психолог');
        for ($i = 0; $i < 23; $i++) {
            $student = $this->user(Role::STUDENT, 'Студент');
            $profile = StudentProfile::query()->create([
                'user_id' => $student->id,
                'full_name' => 'Pagination student '.$i,
                'iin' => sprintf('%012d', $i + 1),
            ]);
            $this->snapshot($profile, 'hads', 5);
        }

        $this->actingAs($psychologist)
            ->get(route('reports.test-scores.index', ['q' => 'Pagination', 'test' => 'hads', 'page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('snapshots.data', 3)
                ->where('snapshots.total', 23)
                ->where('snapshots.current_page', 2)
                ->where('snapshots.last_page', 2)
                ->where('snapshots.from', 21)
                ->where('snapshots.to', 23)
                ->where('studentCount', 23)
                ->where('scaleCount', 23)
                ->where('snapshots.data.0.completed_tests', 1)
                ->where('snapshots.data.0.completed_scales', 1)
                ->where('snapshots.prev_page_url', fn ($url) => str_contains($url, 'q=Pagination') && str_contains($url, 'test=hads')));

        $this->get(route('reports.test-scores.index', ['q' => 'no matches']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('snapshots.total', 0)
                ->where('scaleCount', 0)
                ->where('studentCount', 0));
    }

    public function test_csv_does_not_execute_student_supplied_formula_text(): void
    {
        $this->seed(RoleSeeder::class);
        $psychologist = $this->user(Role::ADMINISTRATION, 'Психолог');
        $student = $this->user(Role::STUDENT, 'Студент');
        $profile = StudentProfile::query()->create([
            'user_id' => $student->id,
            'full_name' => '=1+1',
            'iin' => '123456789012',
        ]);
        $this->snapshot($profile, 'hads', 5);

        $csv = $this->actingAs($psychologist)
            ->get(route('reports.test-scores.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
    }

    private function user(string $role, string $position): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('slug', $role)->firstOrFail()->id,
            'position' => $position,
        ]);
    }

    private function snapshot(StudentProfile $profile, string $key, int $score, ?string $iin = null): StudentSurveyResultSnapshot
    {
        return StudentSurveyResultSnapshot::query()->create([
            'student_profile_id' => $profile->id,
            'source_iin' => $iin ?? $profile->iin,
            'survey_key' => $key,
            'survey_name' => $key === 'temperament_formula' ? 'Формула темперамента' : 'HADS',
            'status' => 'calculated',
            'metrics' => [['label' => 'Шкала', 'score' => $score, 'maximum' => 20, 'level' => null]],
            'content_hash' => hash('sha256', (string) $score),
            'source_order' => 0,
        ]);
    }
}
