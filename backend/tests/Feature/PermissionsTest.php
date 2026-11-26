<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Who may do what (B3; DEC-015, DEC-016, DEC-028). */
class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    public const MATRIX = [
        //                         super_admin admin  agent  client
        'manage-admin-users'   => [true,  false, false, false],
        'manage-settings'      => [true,  false, false, false],
        'delete-permanently'   => [true,  false, false, false],
        'manage-agents'        => [true,  true,  false, false],
        'approve-listings'     => [true,  true,  false, false],
        'view-all-leads'       => [true,  true,  false, false],
        'manage-content'       => [true,  true,  false, false],
        'manage-own-listings'  => [true,  true,  true,  false],
        'edit-own-profile'     => [true,  true,  true,  true],
    ];

    public static function abilities(): array
    {
        return array_map(fn ($k) => [$k], array_combine(array_keys(self::MATRIX), array_keys(self::MATRIX)));
    }

    private function user(string $role, string $status = 'active'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => $status])->save();

        return $user;
    }

    #[DataProvider('abilities')]
    public function test_each_role_gets_exactly_its_abilities(string $ability): void
    {
        foreach (User::ROLES as $i => $role) {
            $this->assertSame(self::MATRIX[$ability][$i], Gate::forUser($this->user($role))->allows($ability), "$role / $ability");
        }
    }

    #[DataProvider('abilities')]
    public function test_suspended_accounts_have_no_abilities(string $ability): void
    {
        foreach (User::ROLES as $role) {
            $this->assertFalse(Gate::forUser($this->user($role, 'suspended'))->allows($ability), "suspended $role / $ability");
        }
    }
}
