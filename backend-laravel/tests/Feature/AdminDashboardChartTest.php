<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\PendaftaranWisuda;
use App\Models\PeriodeWisuda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_charts_separate_programs_by_faculty_and_include_all_non_draft_data(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
        ]);
        $period = PeriodeWisuda::create([
            'kode' => 'WIS2027',
            'nama_periode' => 'Wisuda 2027',
            'tanggal_wisuda' => '2027-06-01',
            'lokasi' => 'Auditorium',
            'biaya' => 100000,
            'min_ipk' => 2,
            'status' => 'Dibuka',
        ]);

        $registrations = [
            ['Fakultas A', 'Sistem Informasi', 'Menunggu Verifikasi'],
            ['Fakultas A', 'Sistem Informasi', 'Disetujui'],
            ['Fakultas B', 'Sistem Informasi', 'Menunggu Verifikasi'],
        ];
        foreach (range(1, 7) as $index) {
            $registrations[] = ["Fakultas {$index}", "Program {$index}", 'Menunggu Verifikasi'];
        }
        $registrations[] = ['Fakultas A', 'Sistem Informasi', 'Draft'];

        foreach ($registrations as $index => [$faculty, $program, $status]) {
            $user = User::create([
                'email' => "student{$index}@example.test",
                'nama' => "Mahasiswa {$index}",
                'password' => Hash::make('Password123!'),
                'role' => 'mahasiswa',
            ]);
            $student = Mahasiswa::create([
                'user_id' => $user->id,
                'nim' => str_pad((string) (1234567890 + $index), 10, '0', STR_PAD_LEFT),
                'nama' => "Mahasiswa {$index}",
                'email' => $user->email,
                'fakultas' => $faculty,
                'program_studi' => $program,
                'ipk' => 3.5,
                'status_kelulusan' => 'Lulus',
            ]);
            PendaftaranWisuda::create([
                'mahasiswa_id' => $student->id,
                'periode_id' => $period->id,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($admin)->getJson('/api/admin/dashboard')->assertOk();
        $prodi = collect($response->json('perProdi'))->keyBy('label');
        $fakultas = collect($response->json('perFakultas'))->keyBy('label');

        $this->assertCount(9, $prodi);
        $this->assertSame(2, $prodi['Sistem Informasi (Fakultas A)']['jumlah']);
        $this->assertSame(1, $prodi['Sistem Informasi (Fakultas B)']['jumlah']);
        $this->assertSame(2, $fakultas['Fakultas A']['jumlah']);
        $this->assertSame(1, $fakultas['Fakultas B']['jumlah']);
        $this->assertSame(10, $response->json('kartu.total_pendaftar'));
    }
}
