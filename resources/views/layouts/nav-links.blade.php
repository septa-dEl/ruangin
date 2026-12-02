        <div class="ef-label text-muted">// MENU</div>
        <x-nav-item :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Beranda</x-nav-item>
        <x-nav-item :href="route('rooms.index')" icon="search" :active="request()->routeIs('rooms.*')">Cari Ruangan</x-nav-item>
        <x-nav-item :href="route('calendar.index')" icon="calendar" :active="request()->routeIs('calendar.*')">Kalender</x-nav-item>
        <x-nav-item :href="route('bookings.index')" icon="ticket" :active="request()->routeIs('bookings.*')">Pemesanan Saya</x-nav-item>
        @if(in_array(auth()->user()?->role, ['admin', 'dosen'], true))
            <x-nav-item :href="route('monitor.index')" icon="eye" :active="request()->routeIs('monitor.*')">Pantauan Ruangan</x-nav-item>
            <x-nav-item :href="route('schedules.index')" icon="school" :active="request()->routeIs('schedules.*')">Jadwal Mengajar</x-nav-item>
        @endif
        @if(auth()->user()?->isAdmin())
            <div class="h-3"></div>
            <div class="ef-label text-muted">// ADMIN</div>
            <x-nav-item :href="route('admin.bookings.index')" icon="check" :active="request()->routeIs('admin.bookings.*')">Pemantauan Pemesanan</x-nav-item>
            <x-nav-item :href="route('admin.rooms.index')" icon="building" :active="request()->routeIs('admin.rooms.*')">Kelola Ruangan</x-nav-item>
            <x-nav-item :href="route('admin.autoschedule.index')" icon="ai" :active="request()->routeIs('admin.autoschedule.*')">Penjadwalan AI</x-nav-item>
            <x-nav-item :href="route('admin.facilities.index')" icon="radar" :active="request()->routeIs('admin.facilities.*')">Kelola Fasilitas</x-nav-item>
            <x-nav-item :href="route('admin.buildings.index')" icon="building" :active="request()->routeIs('admin.buildings.*')">Kelola Gedung</x-nav-item>
            <x-nav-item :href="route('admin.slots.index')" icon="calendar" :active="request()->routeIs('admin.slots.*')">Kelola Sesi</x-nav-item>
            <x-nav-item :href="route('admin.schedules.index')" icon="school" :active="request()->routeIs('admin.schedules.*') && !request()->routeIs('admin.schedules.import*')">Kelola Jadwal Kuliah</x-nav-item>
            <x-nav-item :href="route('admin.schedules.import')" icon="calendar" :active="request()->routeIs('admin.schedules.import*')">Impor Jadwal</x-nav-item>
            <x-nav-item :href="route('admin.reports.index')" icon="dashboard" :active="request()->routeIs('admin.reports.*')">Laporan Bulanan</x-nav-item>
            <x-nav-item :href="route('admin.users.index')" icon="user" :active="request()->routeIs('admin.users.*')">Kelola Pengguna</x-nav-item>
            <x-nav-item :href="route('admin.audit.index')" icon="check" :active="request()->routeIs('admin.audit.*')">Log Audit</x-nav-item>
        @endif
