<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\PendaftaranWisuda;
use App\Models\PeriodeWisuda;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DuplicateDataPreventionTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_reuse_another_students_nim_or_email_in_profile(): void
    {
        $student = $this->createStudent();
        $otherStudent = $this->createStudent('1234567891', 'other@example.test');

        $nimResponse = $this->actingAs($student)->putJson('/api/student/profil', $this->profilePayload([
            'nim' => $otherStudent->mahasiswa->nim,
        ]));

        $nimResponse->assertBadRequest()
            ->assertJson(['message' => 'NIM sudah terdaftar dalam sistem.']);

        $emailResponse = $this->actingAs($student)->putJson('/api/student/profil', $this->profilePayload([
            'email' => $otherStudent->email,
        ]));

        $emailResponse->assertBadRequest()
            ->assertJson(['message' => 'Email sudah digunakan oleh akun lain.']);
    }

    public function test_admin_cannot_create_a_second_account_with_existing_student_identity(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $student = $this->createStudent();
        ProgramStudi::create([
            'jenjang' => 'S1',
            'nama' => 'Program baru',
            'fakultas' => 'Fakultas baru',
        ]);

        $nimResponse = $this->actingAs($admin)->postJson('/api/admin/mahasiswa', $this->studentPayload([
            'nim' => $student->mahasiswa->nim,
            'email' => 'another@example.test',
        ]));

        $nimResponse->assertBadRequest()
            ->assertJson(['message' => 'NIM sudah terdaftar dalam sistem.']);

        $emailResponse = $this->actingAs($admin)->postJson('/api/admin/mahasiswa', $this->studentPayload([
            'nim' => '1234567891',
            'email' => $student->email,
        ]));

        $emailResponse->assertBadRequest()
            ->assertJson(['message' => 'Email sudah digunakan oleh akun lain.']);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('mahasiswa', 1);
    }

    public function test_admin_must_use_a_compliant_password_when_creating_a_student_account(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        ProgramStudi::create([
            'jenjang' => 'S1',
            'nama' => 'Program baru',
            'fakultas' => 'Fakultas baru',
        ]);

        $this->actingAs($admin)->postJson('/api/admin/mahasiswa', $this->studentPayload([
            'password' => 'password123!',
        ]))->assertBadRequest()
            ->assertJson(['message' => 'Password awal harus mengandung minimal 1 huruf besar.']);

        $this->actingAs($admin)->postJson('/api/admin/mahasiswa', $this->studentPayload())
            ->assertCreated();
        $this->assertDatabaseCount('mahasiswa', 1);
    }

    public function test_admin_cannot_assign_a_program_study_from_another_faculty(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
        ]);
        ProgramStudi::create([
            'jenjang' => 'S1',
            'nama' => 'Sistem Informasi',
            'fakultas' => 'Fakultas Sains dan Teknologi',
        ]);

        $this->actingAs($admin)->postJson('/api/admin/mahasiswa', $this->studentPayload([
            'fakultas' => 'Fakultas Ekonomi',
            'program_studi' => 'S1 - Sistem Informasi',
        ]))->assertBadRequest()
            ->assertJson(['message' => 'Program studi tidak terdaftar pada fakultas yang dipilih.']);
        $this->assertDatabaseCount('mahasiswa', 0);
    }

    public function test_admin_faculty_options_include_catalog_faculties_without_registered_students(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
        ]);
        $this->createStudent();
        ProgramStudi::create([
            'jenjang' => 'S1',
            'nama' => 'Program Fakultas A',
            'fakultas' => 'Fakultas A',
        ]);
        ProgramStudi::create([
            'jenjang' => 'S1',
            'nama' => 'Program Fakultas B',
            'fakultas' => 'Fakultas B',
        ]);

        $response = $this->actingAs($admin)->getJson('/api/admin/opsi')->assertOk();
        $fakultas = $response->json('fakultas');
        $prodi = $response->json('prodi');

        $this->assertContains('Fakultas A', $fakultas);
        $this->assertContains('Fakultas B', $fakultas);
        $this->assertContains('Fakultas lama', $fakultas);
        $this->assertContains([
            'fakultas' => 'Fakultas A',
            'program_studi' => 'S1 - Program Fakultas A',
        ], $prodi);
        $this->assertContains([
            'fakultas' => 'Fakultas B',
            'program_studi' => 'S1 - Program Fakultas B',
        ], $prodi);
        $this->assertContains([
            'fakultas' => 'Fakultas lama',
            'program_studi' => 'Data lama',
        ], $prodi);
    }

    public function test_admin_can_choose_to_include_draft_registrations_in_the_pendaftar_list(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
        ]);
        $student = $this->createStudent();
        $period = PeriodeWisuda::create([
            'kode' => 'WIS2027',
            'nama_periode' => 'Wisuda 2027',
            'tanggal_wisuda' => '2027-06-01',
            'lokasi' => 'Auditorium',
            'biaya' => 100000,
            'min_ipk' => 2,
            'status' => 'Dibuka',
        ]);
        PendaftaranWisuda::create([
            'mahasiswa_id' => $student->mahasiswa->id,
            'periode_id' => $period->id,
            'status' => 'Draft',
        ]);

        $this->actingAs($admin)->getJson('/api/admin/pendaftar')
            ->assertOk()
            ->assertJsonCount(0);

        $this->actingAs($admin)->getJson('/api/admin/pendaftar?termasuk_draft=1')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.status', 'Draft');
    }

    public function test_student_account_email_update_stays_in_sync_with_student_data(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student)->putJson('/api/auth/profil', [
            'nama' => 'Nama Diperbarui',
            'email' => 'updated@example.test',
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'email' => 'updated@example.test',
            'nama' => 'NAMA DIPERBARUI',
        ]);
        $this->assertDatabaseHas('mahasiswa', [
            'user_id' => $student->id,
            'email' => 'updated@example.test',
            'nama' => 'NAMA DIPERBARUI',
        ]);
        $this->actingAs($student)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.nama', 'NAMA DIPERBARUI');
    }

    public function test_student_login_rejects_password_shorter_than_six_characters(): void
    {
        $student = $this->createStudent();

        $this->postJson('/api/auth/login', [
            'email' => $student->email,
            'password' => '12345',
        ])->assertBadRequest()
            ->assertJson(['message' => 'Password minimal 6 karakter.']);
    }

    public function test_admin_login_rejects_password_shorter_than_six_characters(): void
    {
        User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->postJson('/api/auth/admin/login', [
            'email' => 'admin@example.test',
            'password' => '12345',
        ])->assertBadRequest()
            ->assertJson(['message' => 'Password minimal 6 karakter.']);
    }

    public function test_password_creation_and_change_require_uppercase_number_and_symbol(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student)->putJson('/api/auth/password', [
            'password_lama' => 'password123',
            'password_baru' => 'password123!',
        ])->assertBadRequest()
            ->assertJson(['message' => 'Password baru harus mengandung minimal 1 huruf besar.']);

        $this->actingAs($student)->putJson('/api/auth/password', [
            'password_lama' => 'password123',
            'password_baru' => 'Password!',
        ])->assertBadRequest()
            ->assertJson(['message' => 'Password baru harus mengandung minimal 1 angka.']);

        $this->actingAs($student)->putJson('/api/auth/password', [
            'password_lama' => 'password123',
            'password_baru' => 'Password123',
        ])->assertBadRequest()
            ->assertJson(['message' => 'Password baru harus mengandung minimal 1 simbol.']);

        $this->actingAs($student)->putJson('/api/auth/password', [
            'password_lama' => 'password123',
            'password_baru' => 'Password123!',
        ])->assertOk();
    }

    public function test_duplicate_registration_for_same_period_is_rejected_without_creating_a_row(): void
    {
        $student = $this->createStudent();
        $period = PeriodeWisuda::create([
            'kode' => 'WIS2027',
            'nama_periode' => 'Wisuda 2027',
            'tanggal_wisuda' => '2027-06-01',
            'lokasi' => 'Auditorium',
            'biaya' => 100000,
            'min_ipk' => 2,
            'status' => 'Dibuka',
        ]);
        PendaftaranWisuda::create([
            'mahasiswa_id' => $student->mahasiswa->id,
            'periode_id' => $period->id,
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($student)->postJson('/api/student/pendaftaran', [
            'periode_id' => $period->id,
        ]);

        $response->assertBadRequest()
            ->assertJson(['message' => 'Anda sudah melakukan pendaftaran wisuda.']);
        $this->assertDatabaseCount('pendaftaran_wisuda', 1);

        $this->actingAs($student)->putJson('/api/student/profil', $this->profilePayload([
            'nama' => 'Mahasiswa Diperbarui',
        ]))->assertOk();

        $this->assertDatabaseHas('mahasiswa', [
            'user_id' => $student->id,
            'nama' => 'MAHASISWA DIPERBARUI',
        ]);
        $this->assertDatabaseCount('pendaftaran_wisuda', 1);
        $this->actingAs($student)->getJson('/api/student/profil')
            ->assertOk()
            ->assertJsonPath('mahasiswa.nama', 'MAHASISWA DIPERBARUI');
    }

    public function test_database_rejects_duplicate_student_email_even_when_inserted_directly(): void
    {
        $this->createStudent();
        $other = User::create([
            'email' => 'other@example.test',
            'nama' => 'Mahasiswa Lain',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Mahasiswa::create([
            'user_id' => $other->id,
            'nim' => '1234567891',
            'nama' => 'Mahasiswa Lain',
            'email' => 'student@example.test',
            'fakultas' => 'Fakultas lama',
            'program_studi' => 'Data lama',
            'ipk' => 3.5,
            'status_kelulusan' => 'Lulus',
        ]);
    }

    private function createStudent(string $nim = '1234567890', string $email = 'student@example.test'): User
    {
        $user = User::create([
            'email' => $email,
            'nama' => 'Mahasiswa Uji',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
        ]);

        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'nama' => 'Mahasiswa Uji',
            'email' => $email,
            'no_hp' => '081111111111',
            'fakultas' => 'Fakultas lama',
            'program_studi' => 'Data lama',
            'ipk' => 3.5,
            'judul_skripsi' => 'Judul lama',
            'status_kelulusan' => 'Lulus',
            'tahun_masuk' => 2020,
            'tahun_lulus' => 2024,
        ]);

        return $user->load('mahasiswa');
    }

    private function profilePayload(array $overrides = []): array
    {
        return array_merge([
            'nim' => '1234567890',
            'nama' => 'Mahasiswa Uji',
            'email' => 'student@example.test',
            'no_hp' => '081111111111',
            'judul_skripsi' => 'Judul lama',
            'fakultas' => 'Fakultas lama',
            'program_studi' => 'Data lama',
            'ipk' => 3.5,
            'tahun_masuk' => 2020,
            'tahun_lulus' => 2024,
        ], $overrides);
    }

    private function studentPayload(array $overrides = []): array
    {
        return array_merge([
            'nim' => '1234567891',
            'nama' => 'Mahasiswa Baru',
            'email' => 'new@example.test',
            'no_hp' => '081234567890',
            'fakultas' => 'Fakultas baru',
            'program_studi' => 'S1 - Program baru',
            'ipk' => 3.5,
            'status_kelulusan' => 'Lulus',
            'password' => 'Password123!',
        ], $overrides);
    }
}
