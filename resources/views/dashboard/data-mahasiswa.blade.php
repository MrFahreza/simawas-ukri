@extends('layouts.app')

@section('title', 'Data Mahasiswa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/data-mahasiswa.css') }}">
@endpush

@section('content')
    <section class="content-panel">
        <div class="panel-header">
            <h3>Data Mahasiswa</h3>
            <div class="panel-actions">
                <button class="action-btn import-btn"><i class="fa-solid fa-file-import"></i> Import Data Mahasiswa</button>
                <button class="action-btn add-btn"><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>
        </div>

        <div class="search-container">
            <div class="search-bar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Cari berdasarkan NPM atau Nama..." id="search-input">
            </div>
        </div>

        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="sortable" data-sort-key="npm">NPM <i class="fa-solid fa-sort"></i></th>
                        <th class="sortable" data-sort-key="nama">Nama <i class="fa-solid fa-sort"></i></th>
                        <th>Email</th>
                        <th class="sortable" data-sort-key="semester">Semester <i class="fa-solid fa-sort"></i></th>
                        <th>Waktu Ditambahkan</th>
                        <th>Waktu Diubah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="mahasiswa-table-body"></tbody>
            </table>
        </div>
        <div id="pagination-controls" class="pagination-container"></div>
    </section>
@endsection

@section('modals')
    <div id="mahasiswa-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h3 id="modal-title">Tambah Mahasiswa</h3>
            <form id="mahasiswa-form">
                <input type="hidden" id="form-mode" value="add">
                <div class="form-group">
                    <label for="npm">NPM</label>
                    <input type="number" id="npm" inputmode="numeric" required>
                </div>
                <div class="form-group">
                    <label for="nama">Nama</label>
                    <input type="text" id="nama" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" required>
                </div>
                <div class="form-group">
                    <label for="semester">Semester</label>
                    <input type="number" id="semester" min="1" max="14" required>
                </div>
                <button type="submit" id="form-submit-btn" class="save-btn">Simpan</button>
            </form>
        </div>
    </div>

    <input type="file" id="import-file-input" accept=".xlsx, .xls" style="display: none;">
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/data-mahasiswa.js') }}"></script>
@endpush
