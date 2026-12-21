<html>
<head></head>
<body>
    <div style="font-family: 'Times New Roman', Times, serif; font-size: 18px; color: #333333;">
        <p>Yth. {{ $nama }},</p>
        <p>Kami informasikan bahwa hasil penilaian kinerja Anda untuk periode <b>{{ $periode }}</b> berada di bawah standar yang ditetapkan.<br>
        Berikut adalah rincian penilaian dan kriteria yang perlu Anda tingkatkan:</p>

        <h4 style="margin-bottom: 5px;">Rincian Penilaian Anda:</h4>
        @include('emails._rincian')

        <h4 style="margin-bottom: 5px;">Kriteria yang Perlu Ditingkatkan:</h4>
        <ul style="margin-top: 0;">
            @foreach ($kriteriaLemah as $kriteria)
                <li>{{ $kriteria }}</li>
            @endforeach
        </ul>

        <p>Kami mendorong Anda untuk lebih fokus dan meningkatkan kinerja pada kriteria di atas pada periode selanjutnya.<br>
        Jika Anda memerlukan diskusi lebih lanjut, silakan hubungi Dosen Wali, KAPRODI, atau Bagian Kemahasiswaan.</p>

        <p>Terima kasih atas perhatian Anda.</p>
        <br>
        <p>Hormat kami,<br>
        Sistem Pengawasan Mahasiswa UKRI</p>
    </div>
</body>
</html>
