<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InitialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialSeederFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_accounts_have_no_published_password_and_must_change_it(): void
    {
        $this->seed(InitialSeeder::class);

        $this->assertSame(3, User::whereIn('username', ['SuperAdmin', 'admin', 'usuario'])->where('must_change_password', true)->count());
        $this->assertDoesNotMatchRegularExpression(
            '/(Hash::make|bcrypt)\(\s*[\'"]/',
            file_get_contents(database_path('seeders/InitialSeeder.php'))
        );
    }

    public function test_running_it_again_keeps_password_and_does_not_reactivate(): void
    {
        $this->seed(InitialSeeder::class);
        $user = User::where('username', 'admin')->firstOrFail();
        $user->update(['active' => false]);
        $hash = $user->fresh()->password;

        $this->seed(InitialSeeder::class);

        $this->assertFalse($user->fresh()->active);
        $this->assertSame($hash, $user->fresh()->password);
    }
}
