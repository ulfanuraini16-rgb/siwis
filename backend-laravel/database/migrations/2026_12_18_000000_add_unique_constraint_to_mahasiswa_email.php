<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mahasiswa') || !Schema::hasColumn('mahasiswa', 'email')) {
            throw new RuntimeException('Tabel mahasiswa.email tidak ditemukan; constraint email unik tidak dapat diterapkan.');
        }

        if (Schema::hasIndex('mahasiswa', ['email'], 'unique')) {
            return;
        }

        $duplicateExists = DB::table('mahasiswa')
            ->select('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateExists) {
            throw new RuntimeException('Ada email mahasiswa duplikat. Tidak ada data yang dihapus; selesaikan duplikat sebelum menjalankan migrasi ini.');
        }

        $emailUsedByAnotherAccount = DB::table('mahasiswa as m')
            ->join('users as owner', 'owner.id', '=', 'm.user_id')
            ->join('users as other', 'other.email', '=', 'm.email')
            ->whereColumn('other.id', '<>', 'owner.id')
            ->exists();

        if ($emailUsedByAnotherAccount) {
            throw new RuntimeException('Ada email mahasiswa yang digunakan akun lain. Tidak ada data yang diubah; selesaikan konflik sebelum menjalankan migrasi ini.');
        }

        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->unique('email', 'uq_mahasiswa_email');
        });
    }

    public function down(): void
    {
        if (Schema::hasIndex('mahasiswa', 'uq_mahasiswa_email')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->dropUnique('uq_mahasiswa_email');
            });
        }
    }
};
