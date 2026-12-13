<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_or_delete_users(): void
    {
        $target = User::factory()->create();

        $this->post(route('users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('login'));

        $this->delete(route('users.destroy', $target))->assertRedirect(route('login'));
        $this->assertModelExists($target);
    }

    public function test_authenticated_user_can_create_user_with_lowercased_email_and_hashed_password(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => '  Budi Santoso  ',
            'email' => '  Budi@Example.COM  ',
            'password' => 'secret1234',
            'range' => '90',
        ]);

        $response->assertRedirect(route('omset.index', ['range' => '90']));
        $response->assertSessionHas('success', 'Akun pengguna baru berhasil ditambahkan.');

        $created = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('Budi Santoso', $created->name);
        $this->assertTrue(Hash::check('secret1234', $created->password));
    }

    public function test_store_user_validation_uses_user_creation_error_bag(): void
    {
        $admin = User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->actingAs($admin)
            ->from(route('omset.index'))
            ->post(route('users.store'), [
                'name' => '',
                'email' => 'EXISTING@example.com',
                'password' => 'short',
            ]);

        $response->assertRedirect(route('omset.index'));
        $response->assertSessionHasErrorsIn('userCreation', [
            'name' => 'Nama lengkap wajib diisi.',
            'email' => 'Email tersebut sudah terdaftar.',
            'password' => 'Password minimal terdiri dari 8 karakter.',
        ]);
    }

    public function test_authenticated_user_can_delete_another_user(): void
    {
        $admin = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('users.destroy', $otherUser), [
            'range' => '7',
        ]);

        $response->assertRedirect(route('omset.index', ['range' => '7']));
        $response->assertSessionHas('success', 'Akun pengguna berhasil dihapus.');
        $this->assertModelMissing($otherUser);
    }

    public function test_authenticated_user_cannot_delete_their_own_account_from_user_management(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('users.destroy', $admin));

        $response->assertRedirect(route('omset.index', ['range' => '30']));
        $response->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        $this->assertModelExists($admin);
    }
}
