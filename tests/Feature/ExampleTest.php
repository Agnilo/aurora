<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ExampleTest extends TestCase
{
    use RefreshDatabase;
    public function test_localized_home_is_accessible(): void
    {
        $this->get('/')->assertRedirect('/' . config('app.locale'));
        $this->get('/lt')->assertOk();
        $this->get('/en')->assertOk();
    }
    public function test_health_endpoint_is_accessible(): void
    {
        $this->get('/up')->assertOk();
    }
}
