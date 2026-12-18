<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'mahasiswa')
            ->select('id', 'nama')
            ->orderBy('id')
            ->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    $nama = mb_strtoupper($user->nama, 'UTF-8');
                    if ($nama !== $user->nama) {
                        DB::table('users')->where('id', $user->id)->update(['nama' => $nama]);
                    }
                }
            });

        DB::table('mahasiswa')
            ->select('id', 'user_id', 'nama')
            ->orderBy('id')
            ->chunkById(200, function ($students) {
                foreach ($students as $student) {
                    $nama = mb_strtoupper($student->nama, 'UTF-8');
                    if ($nama !== $student->nama) {
                        DB::table('mahasiswa')->where('id', $student->id)->update(['nama' => $nama]);
                    }

                    DB::table('users')
                        ->where('id', $student->user_id)
                        ->where('role', 'mahasiswa')
                        ->update(['nama' => $nama]);
                }
            });
    }

    public function down(): void
    {
        // The original letter casing cannot be recovered.
    }
};
