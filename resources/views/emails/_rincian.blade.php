<ul style="margin-top: 0;">
    <li><b>Keaktifan Organisasi:</b> {{ json_encode((float) $penilaian['keaktifan_organisasi']) }}</li>
    <li><b>IPK:</b> {{ json_encode((float) $penilaian['ipk']) }}</li>
    <li><b>Persentase Kehadiran:</b> {{ number_format($penilaian['persentase_kehadiran'] * 100, 2, '.', '') }}%</li>
</ul>
