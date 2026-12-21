<div class="sidebar-logo">
    <a href="{{ url('/dashboard') }}">
        <div class="logo-icon">S</div>
        <span>SIMAWAS UKRI</span>
    </a>
</div>
<nav class="sidebar-nav">
    <ul>
        <li @class(['active' => request()->is('dashboard/data-mahasiswa')])>
            <a href="{{ url('/dashboard/data-mahasiswa') }}">
                <i class="fa-solid fa-users"></i>
                <span>Data Mahasiswa</span>
            </a>
        </li>
        <li @class(['active' => request()->is('dashboard/penilaian-mahasiswa')])>
            <a href="{{ url('/dashboard/penilaian-mahasiswa') }}">
                <i class="fa-solid fa-award"></i>
                <span>Penilaian Mahasiswa</span>
            </a>
        </li>
        <li @class(['active' => request()->is('dashboard/tambah-jadwal')])>
            <a href="{{ url('/dashboard/tambah-jadwal') }}">
                <i class="fa-solid fa-calendar-plus"></i>
                <span>Tambah Jadwal</span>
            </a>
        </li>
        <li @class(['active' => request()->is('dashboard/ubah-email')])>
            <a href="{{ url('/dashboard/ubah-email') }}">
                <i class="fa-solid fa-envelope"></i>
                <span>Ubah Email Admin</span>
            </a>
        </li>
        <li @class(['active' => request()->is('ubah-password')])>
            <a href="{{ url('/ubah-password') }}">
                <i class="fa-solid fa-key"></i>
                <span>Ubah Password</span>
            </a>
        </li>
        <li class="logout-item">
            <a href="{{ url('/login') }}">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</nav>
