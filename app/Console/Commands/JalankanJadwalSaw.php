<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Saw\SawService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class JalankanJadwalSaw extends Command
{
    protected $signature = 'simawas:jalankan-jadwal';

    protected $description = 'Jalankan perhitungan SAW untuk jadwal yang sudah jatuh tempo';

    public function handle(SawService $saw): int
    {
        $jatuhTempo = Jadwal::where('selesai', false)->where('jalankan_pada', '<=', now())->orderBy('jalankan_pada')->get();

        foreach ($jatuhTempo as $jadwal) {
            $diklaim = Jadwal::where('id', $jadwal->id)->where('selesai', false)->update(['selesai' => true]);
            if ($diklaim !== 1) {
                continue;
            }

            try {
                $saw->jalankanJadwal($jadwal);
                $this->info("Jadwal '{$jadwal->nama_periode}' selesai dijalankan.");
            } catch (Throwable $e) {
                Jadwal::where('id', $jadwal->id)->update(['selesai' => false]);
                Log::error("Jadwal {$jadwal->id} gagal: {$e->getMessage()}");
                $this->error("Jadwal '{$jadwal->nama_periode}' gagal: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
