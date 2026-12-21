@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}">
@endpush

@section('content')
    <section class="content-panel">
        <div class="panel-header">
            <h3>Hasil Penilaian Mahasiswa</h3>
            <div class="panel-actions">
                <a href="#" class="action-btn export-btn"><i class="fa-solid fa-file-export"></i> Ekspor Data</a>
                <a href="#" class="action-btn assess-btn"><i class="fa-solid fa-calculator"></i> Lakukan Penilaian (SAW)</a>
            </div>
        </div>
        <div class="info-toolbar">
            <div id="summary-container" class="summary-container"></div>
            <div class="search-container">
                <div class="search-bar">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Cari berdasarkan NPM atau Nama..." id="search-input">
                </div>
            </div>
        </div>

        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="sortable" data-sort-key="ranking_saw">Ranking <i class="fa-solid fa-sort"></i></th>
                        <th>NPM</th>
                        <th>Nama</th>
                        <th>Hasil Penilaian (SAW)</th>
                        <th>Hasil Penilaian (Standar)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="assessment-table-body"></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush
