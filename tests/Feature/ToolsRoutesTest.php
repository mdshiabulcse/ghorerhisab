<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ToolsRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.tools_secret' => 'test-tools-secret']);
    }

    public function test_wrong_token_returns_404(): void
    {
        $this->get('/tools/cache-clear/wrong')->assertNotFound();
        $this->get('/tools/optimize-clear/wrong')->assertNotFound();
        $this->get('/tools/storage-link/wrong')->assertNotFound();
        $this->get('/tools/migrate/wrong')->assertNotFound();
    }

    public function test_empty_secret_disables_routes(): void
    {
        config(['app.tools_secret' => '']);

        $this->get('/tools/cache-clear/test-tools-secret')->assertNotFound();
    }

    public function test_valid_token_runs_cache_clear(): void
    {
        Artisan::shouldReceive('call')->once()->with('cache:clear')->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn("Application cache cleared!\n");

        $this->get('/tools/cache-clear/test-tools-secret')
            ->assertOk()
            ->assertSee('cache:clear OK');
    }

    public function test_valid_token_runs_optimize_clear_steps(): void
    {
        Artisan::shouldReceive('call')->andReturn(0);
        Artisan::shouldReceive('output')->andReturn("OK\n");

        $this->get('/tools/optimize-clear/test-tools-secret')
            ->assertOk()
            ->assertSee('optimize:clear OK')
            ->assertSee('cache:clear:');
    }

    public function test_valid_token_runs_migrate(): void
    {
        Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true])->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn("Nothing to migrate.\n");

        $this->get('/tools/migrate/test-tools-secret')
            ->assertOk()
            ->assertSee('migrate OK');
    }
}
