@extends('layouts.app')

@section('title', 'Penilaian Mahasiswa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/penilaian-mahasiswa.css') }}">
@endpush

@section('content')
    <section class="content-panel">
        <div class="panel-header">
            <h3>Data Penilaian Mahasiswa</h3>
            <div class="panel-actions">
                <button class="action-btn import-btn"><i class="fa-solid fa-file-import"></i> Import Penilaian Mahasiswa</button>
                <button class="action-btn add-btn"><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>
        </div>

        <div class="search-container">
            <div class="search-bar">
                <input type="text" placeholder="Cari berdasarkan NPM atau Nama..." id="search-input">
            </div>
        </div>

        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NPM</th>
                        <th>Nama</th>
                        <th class="sortable" data-sort-key="keaktifan_organisasi">Keaktifan Organisasi <i class="fa-solid fa-sort"></i></th>
                        <th class="sortable" data-sort-key="ipk">IPK <i class="fa-solid fa-sort"></i></th>
                        <th class="sortable" data-sort-key="persentase_kehadiran">Kehadiran <i class="fa-solid fa-sort"></i></th>
                        <th>Waktu Ditambahkan</th>
                        <th>Waktu Diubah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="penilaian-table-body"></tbody>
            </table>
        </div>
        <div id="pagination-controls" class="pagination-container"></div>
    </section>
@endsection

@section('modals')
    <div id="penilaian-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h3 id="modal-title">Tambah Penilaian</h3>
            <form id="penilaian-form">
                <input type="hidden" id="form-mode" value="add">
                <div class="form-group">
                    <label for="npm">NPM - Nama Mahasiswa</label>
                    <select id="npm" required></select>
                </div>
                <div class="form-group">
                    <label for="jabatan_struktur">Jabatan Struktur (0-5)</label>
                    <input type="number" id="jabatan_struktur" min="0" max="5" required>
                </div>
                <div class="form-group">
                    <label for="keterlibatan_program_kerja">Keterlibatan Program Kerja (0-5)</label>
                    <input type="number" id="keterlibatan_program_kerja" min="0" max="5" required>
                </div>
                <div class="form-group">
                    <label for="penilaian_kinerja">Penilaian Kinerja (0-5)</label>
                    <input type="number" id="penilaian_kinerja" min="0" max="5" required>
                </div>
                <div class="form-group">
                    <label for="keikutsertaan_lomba">Keikutsertaan Lomba (0-5)</label>
                    <input type="number" id="keikutsertaan_lomba" min="0" max="5" required>
                </div>
                <div class="form-group">
                    <label for="ipk">IPK (Contoh: 3.75)</label>
                    <input type="number" id="ipk" step="0.01" min="0" max="4" required>
                </div>
                <div class="form-group">
                    <label for="persentase_kehadiran">Persentase Kehadiran (Contoh: 95 untuk 95%)</label>
                    <input type="number" id="persentase_kehadiran" step="1" min="0" max="100" required>
                </div>
                <button type="submit" id="form-submit-btn" class="save-btn">Simpan</button>
            </form>
        </div>
    </div>

    <input type="file" id="import-file-input" accept=".xlsx, .xls" style="display: none;">
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/penilaian-mahasiswa.js') }}"></script>
@endpush
