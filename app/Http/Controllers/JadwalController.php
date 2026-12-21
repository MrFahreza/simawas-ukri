<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class JadwalController extends Controller
{
    public function index(): JsonResponse
    {
        $data = Jadwal::orderBy('id')->get()->map(fn (Jadwal $j) => [
            '_id' => (string) $j->id,
            'job_id' => (string) $j->id,
            'period_name' => $j->nama_periode,
            'run_date' => $j->jalankan_pada->toIso8601String(),
            'status' => $j->selesai,
            'created_at' => $j->created_at->toIso8601String(),
        ]);

        return $this->api(200, 'OK', ['data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $waktu = $request->input('run_date');
        $periode = $request->input('period_name');

        if (! $waktu || ! $periode) {
            return $this->api(400, 'run_date dan period_name dibutuhkan');
        }

        try {
            $jalankanPada = Carbon::parse($waktu, config('app.timezone'));
        } catch (Throwable) {
            return $this->api(400, 'Format tanggal tidak valid. Gunakan YYYY-MM-DDTHH:MM');
        }
        if ($jalankanPada->isPast()) {
            return $this->api(400, 'Waktu jadwal tidak boleh di masa lalu.');
        }

        Jadwal::create(['nama_periode' => $periode, 'jalankan_pada' => $jalankanPada]);

        return $this->api(201, "Jadwal untuk '{$periode}' berhasil dibuat.");
    }

    public function destroy(string $id): JsonResponse
    {
        $jadwal = ctype_digit($id) ? Jadwal::find($id) : null;
        if (! $jadwal) {
            return $this->api(404, "Jadwal '{$id}' tidak ditemukan di database.");
        }

        $jadwal->delete();

        return $this->api(200, "Jadwal '{$id}' berhasil dihapus.");
    }
}
