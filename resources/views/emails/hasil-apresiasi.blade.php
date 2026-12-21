<html>
<head></head>
<body>
    <div style="font-family: 'Times New Roman', Times, serif; font-size: 18px; color: #333333;">
        <p>Yth. {{ $nama }},</p>
        <p><b>Selamat!</b> Hasil penilaian kinerja Anda untuk periode <b>{{ $periode }}</b> telah <b>memenuhi standar</b> yang ditetapkan.<br>
        Terus pertahankan dan tingkatkan prestasi Anda.</p>

        <h4 style="margin-bottom: 5px;">Berikut adalah rincian penilaian Anda:</h4>
        @include('emails._rincian')

        <p>Terima kasih atas dedikasi dan kerja keras Anda.</p>
        <br>
        <p>Hormat kami,<br>
        Sistem Pengawasan Mahasiswa UKRI</p>
    </div>
</body>
</html>
