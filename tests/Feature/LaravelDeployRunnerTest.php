<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\Hosting\LaravelDeployRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LaravelDeployRunnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['hosting.base_domain' => 'tefa.my.id']);
    }

    public function test_runner_does_nothing_when_disabled(): void
    {
        config(['hosting.laravel_deploy.enabled' => false]);
        $project = $this->makeProject();

        $runner = $this->fakeRunner('ignored', 0);
        $runner->run($project);

        $this->assertNull($runner->lastCommand);
        $this->assertDatabaseMissing('deployment_logs', ['project_id' => $project->id, 'action' => 'laravel_deploy']);
    }

    public function test_successful_deploy_runs_script_with_escaped_args_and_hides_the_db_password(): void
    {
        config(['hosting.laravel_deploy.enabled' => true, 'hosting.laravel_deploy.script' => '/usr/local/bin/deploy-laravel.sh']);
        $project = $this->makeProject();

        $runner = $this->fakeRunner("composer ok\npassword=Rahasia123\n", 0);
        $runner->run($project);

        $this->assertSame(
            "'/usr/local/bin/deploy-laravel.sh' 'kel9-demo.tefa.my.id' 'pbl_demo' 'pbl_demo' 'Rahasia123'",
            $runner->lastCommand
        );

        $log = $project->deploymentLogs()->where('action', 'laravel_deploy')->where('status', 'success')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('Rahasia123', (string) $log->output);
        $this->assertStringContainsString('[disembunyikan]', (string) $log->output);
    }

    public function test_non_zero_exit_code_throws_and_logs_an_error_without_the_password(): void
    {
        config(['hosting.laravel_deploy.enabled' => true]);
        $project = $this->makeProject();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exit code 3');

        try {
            $this->fakeRunner('composer failed Rahasia123', 3)->run($project);
        } finally {
            $log = $project->deploymentLogs()->where('action', 'laravel_deploy')->where('status', 'error')->first();
            $this->assertNotNull($log);
            $this->assertStringNotContainsString('Rahasia123', (string) $log->output);
        }
    }

    public function test_invalid_domain_is_rejected_before_anything_runs(): void
    {
        config(['hosting.laravel_deploy.enabled' => true]);
        $project = $this->makeProject();
        $project->subdomain = 'x; rm -rf /';

        $runner = $this->fakeRunner('', 0);

        $this->expectException(RuntimeException::class);
        try {
            $runner->run($project);
        } finally {
            $this->assertNull($runner->lastCommand);
        }
    }

    public function test_student_never_sees_laravel_deploy_log_entries(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeProject($student);
        $project->recordLog('laravel_deploy', 'info', 'Menjalankan skrip deploy Laravel untuk kel9-demo.tefa.my.id');

        $this->actingAs($student)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('skrip deploy Laravel');
    }

    private function fakeRunner(string $output, int $exitCode): LaravelDeployRunner
    {
        return new class($output, $exitCode) extends LaravelDeployRunner
        {
            public ?string $lastCommand = null;

            public function __construct(private string $fakeOutput, private int $fakeExit) {}

            protected function execute(string $command): array
            {
                $this->lastCommand = $command;

                return [$this->fakeOutput, $this->fakeExit];
            }
        };
    }

    private function makeProject(?User $student = null): Project
    {
        $student ??= User::factory()->create(['role' => 'student']);

        return Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 9',
            'project_title' => 'Proyek Laravel',
            'subdomain' => 'kel9-demo',
            'stack' => ProjectStack::Laravel,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'needs_database' => true,
            'db_name' => 'pbl_demo',
            'db_username' => 'pbl_demo',
            'db_password' => 'Rahasia123',
            'status' => ProjectStatus::Provisioning,
        ]);
    }
}
