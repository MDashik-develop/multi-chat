<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DatabaseUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class DatabaseUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_are_told_about_a_waiting_update_and_can_run_it(): void
    {
        $this->mock(DatabaseUpdate::class, function (MockInterface $mock): void {
            $mock->allows('isPending')->andReturnTrue();
            $mock->expects('run')->once();
        });

        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('ডাটাবেস আপডেট করুন');
        $this->post('/update-database')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee('ডাটাবেস আপডেট করুন');
        $this->from('/settings')->post('/update-database')->assertRedirect('/settings')->assertSessionHas('ok');
    }

    public function test_failed_update_is_shown(): void
    {
        $this->mock(DatabaseUpdate::class, fn (MockInterface $mock) => $mock->expects('run')->andThrow(new RuntimeException('no permission')));

        $this->actingAs(User::factory()->admin()->create())->post('/update-database')->assertSessionHasErrors('database');
    }

    public function test_up_to_date_database_shows_nothing(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->assertDontSee('ডাটাবেস আপডেট করুন');
    }
}
