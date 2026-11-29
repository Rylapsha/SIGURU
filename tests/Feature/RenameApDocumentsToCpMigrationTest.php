<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenameApDocumentsToCpMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_ap_documents_are_renamed_to_cp(): void
    {
        $guru = Guru::create([
            'nip' => 'guru-migrasi-ap',
            'nama_lengkap' => 'Guru Migrasi',
            'golongan' => 'III/a',
            'mata_pelajaran' => 'Matematika',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $dokumen = Dokumen::create([
            'guru_id' => $guru->id,
            'jenis_dokumen' => 'AP',
            'kelas' => '7',
            'mata_pelajaran' => 'Matematika',
            'semester' => '1',
            'tahun_ajaran' => '2026/2027',
            'nama_file' => 'cp-lama.pdf',
            'file_path' => 'dokumen/cp-lama.pdf',
        ]);

        $migration = require database_path(
            'migrations/2026_11_19_000002_rename_ap_documents_to_cp.php'
        );
        $migration->up();

        $this->assertDatabaseMissing('dokumens', [
            'id' => $dokumen->id,
            'jenis_dokumen' => 'AP',
        ]);
        $this->assertDatabaseHas('dokumens', [
            'id' => $dokumen->id,
            'jenis_dokumen' => 'CP',
        ]);
    }
}
