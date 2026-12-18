<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportWorkbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_all_data_as_a_single_workbook_with_separate_sheets(): void
    {
        $admin = User::create([
            'email' => 'admin@example.test',
            'nama' => 'Admin',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)
            ->get('/api/export/semua?fakultas=Fakultas%20Uji&program_studi=S1%20-%20Sistem%20Informasi')
            ->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'siwis-export-');
        $this->assertNotFalse($path);
        $spreadsheet = null;

        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);

            $this->assertSame([
                'Peserta Wisuda',
                'Data Pendaftar',
                'Disetujui',
                'Kehadiran',
                'Rekap Fakultas',
                'Rekap Prodi',
            ], $spreadsheet->getSheetNames());
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $this->assertStringContainsString('Fakultas: Fakultas Uji', $sheet->getCell('A2')->getValue());
                $this->assertStringContainsString('Prodi: S1 - Sistem Informasi', $sheet->getCell('A2')->getValue());
            }
        } finally {
            $spreadsheet?->disconnectWorksheets();
            unlink($path);
        }
    }
}
