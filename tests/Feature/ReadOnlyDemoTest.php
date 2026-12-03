<?php

namespace Tests\Feature;

use App\Models\Composer;
use App\Models\Composition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadOnlyDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (env('OPUS_EXPECT_MYSQL') === true) {
            $this->assertSame('mysql', config('database.default'));
            $this->assertSame('mysql', \Illuminate\Support\Facades\DB::connection()->getDriverName());
            $this->assertSame('opus_test', \Illuminate\Support\Facades\DB::connection()->getDatabaseName());
        }
        $this->seed();
        config(['opus.demo_read_only' => true]);
    }

    public function test_catalogue_and_public_details_remain_accessible(): void
    {
        $composer = Composer::where('name', 'Johann Sebastian Bach')->firstOrFail();
        $composition = Composition::where('composer_id', $composer->id)->firstOrFail();

        $this->get('/')->assertRedirect('/catalogue');
        $this->get('/catalogue?q=Bach')->assertOk()
            ->assertSee('Johann Sebastian Bach')
            ->assertSee('Demonstração de consulta do catálogo')
            ->assertDontSee('Criar conta')
            ->assertDontSee('Iniciar sessão para guardar');
        $this->get('/composers/'.$composer->id)->assertOk();
        $this->get('/compositions/'.$composition->id)->assertOk();
        $this->get('/sources')->assertOk();
        $this->get('/not-an-opus-page')->assertNotFound();
    }

    public function test_guest_cannot_access_authentication_or_mutations(): void
    {
        $composer = Composer::firstOrFail();
        $composition = Composition::firstOrFail();
        $this->get('/login')->assertForbidden();
        $this->get('/register')->assertForbidden();
        $this->post('/register', [])->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
        $this->post('/composers/'.$composer->id.'/favorite')->assertForbidden();
        $this->put('/composers/'.$composer->id, ['name' => 'Changed'])->assertForbidden();
        $this->delete('/compositions/'.$composition->id)->assertForbidden();
        $this->assertDatabaseHas('composers', ['id' => $composer->id, 'name' => $composer->name]);
        $this->assertDatabaseHas('compositions', ['id' => $composition->id]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_even_an_existing_authenticated_admin_cannot_mutate_the_demo(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $composer = Composer::firstOrFail();

        $this->actingAs($user)->get('/admin/openopus')->assertForbidden();
        $this->post('/admin/openopus/composers', [])->assertForbidden();
        $this->get('/composers/'.$composer->id.'/edit')->assertForbidden();
        $this->put('/composers/'.$composer->id, ['name' => 'Changed'])->assertForbidden();
        $this->delete('/composers/'.$composer->id)->assertForbidden();
        $this->assertDatabaseHas('composers', ['id' => $composer->id, 'name' => $composer->name]);
    }

    public function test_normal_academic_mode_preserves_existing_guest_access_rules(): void
    {
        config(['opus.demo_read_only' => false]);
        $composer = Composer::firstOrFail();
        $this->get('/catalogue')->assertOk()->assertSee('Criar conta');
        $this->get('/composers/'.$composer->id.'/edit')->assertRedirect('/login');
    }
}
