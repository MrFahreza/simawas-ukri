@extends('layouts.app')

@section('title', 'Jadwal Penilaian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/tambah-jadwal.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@section('content')
    <section class="content-panel">
        <div class="panel-header">
            <h3>Jadwal Perhitungan SAW</h3>
            <div class="panel-actions">
                <button class="action-btn add-btn"><i class="fa-solid fa-plus"></i> Tambah Jadwal</button>
            </div>
        </div>
        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal Dibuat</th>
                        <th>Jam Dibuat</th>
                        <th>Nama Periode</th>
                        <th>Akan Dijalankan Pada</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="jadwal-table-body"></tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    <div id="jadwal-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h3 id="modal-title">Tambah Jadwal Baru</h3>
            <form id="jadwal-form">
                <div class="form-group">
                    <label for="period_name">Nama Periode</label>
                    <input type="text" id="period_name" placeholder="Contoh: Penilaian Semester Genap 2025" required>
                </div>
                <div class="form-group">
                    <label for="run_date_picker">Tanggal Dijalankan</label>
                    <input type="text" id="run_date_picker" placeholder="Pilih tanggal..." required>
                </div>
                <div class="form-group">
                    <label for="run_time_picker">Jam Dijalankan (WIB)</label>
                    <input type="text" id="run_time_picker" placeholder="Pilih jam..." required>
                </div>
                <button type="submit" class="save-btn">Simpan Jadwal</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    <script src="{{ asset('assets/js/tambah-jadwal.js') }}"></script>
@endpush
