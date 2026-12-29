<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeding_skips_admin_when_password_is_not_configured(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.env' => 'production',
            'app.admin_seed.password' => null,
        ]);

        $this->app->make(AdminUserSeeder::class)->run();

        $this->assertDatabaseMissing('users', [
            'email' => 'admin@sdnlingkung.sch.id',
        ]);
    }

    public function test_production_seeding_uses_configured_admin_password(): void
    {
        $password = 'test-only-unique-password';

        $this->app['env'] = 'production';
        config([
            'app.env' => 'production',
            'app.admin_seed.password' => $password,
        ]);

        $this->app->make(AdminUserSeeder::class)->run();

        $user = User::where('email', 'admin@sdnlingkung.sch.id')->firstOrFail();

        $this->assertTrue(Hash::check($password, $user->password));
    }
}
