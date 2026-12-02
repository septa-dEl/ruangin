@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal';
    $label = 'flex flex-col gap-1.5 text-[13px] font-medium';
    $editing = old('_room') ? $rooms->firstWhere('id', (int) old('_room')) : null;
    $reopen = $errors->any() && old('_form') === 'room';
    $roomData = [];
    foreach ($rooms as $r) {
        $roomData[$r->id] = [
            'name' => $r->name, 'building_id' => $r->building_id, 'capacity' => $r->capacity, 'type' => $r->type,
            'active' => (bool) $r->is_active, 'photo' => $r->photoUrl(), 'facilities' => $r->facilities->pluck('id')->all(),
        ];
    }
@endphp
<dialog id="room-dialog" data-reopen="{{ $reopen ? '1' : '' }}" aria-labelledby="rd-title"
        class="p-0 w-[calc(100%-32px)] max-w-xl bg-white text-ink border border-line rounded-lg shadow-2xl backdrop:bg-deep/60 m-auto max-h-[92vh] overflow-y-auto">
    <form id="room-form" method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.rooms.update', $editing) : route('admin.rooms.store') }}"
          data-store="{{ route('admin.rooms.store') }}" data-update="{{ url('admin/ruangan') }}"
          class="corner-cut border-l-[3px] border-ink">
        @csrf
        <input type="hidden" name="_form" value="room">
        <input type="hidden" name="_room" id="rd-id" value="{{ $editing?->id }}">
        <input type="hidden" name="_method" id="rd-method" value="{{ $editing ? 'PUT' : 'POST' }}">
        <div class="px-6 pt-6 pb-2 flex items-start justify-between gap-4">
            <div>
                <div class="ef-label text-muted mb-2" id="rd-tag">// {{ $editing ? 'Ubah ruangan' : 'Ruangan baru' }}</div>
                <h2 id="rd-title" class="text-2xl font-bold leading-tight">{{ $editing ? 'Ubah ruangan' : 'Tambah ruangan' }}</h2>
                <p class="text-sm text-muted mt-1">Data ini dipakai untuk pencarian dan rekomendasi AI</p>
            </div>
            <button type="button" id="rd-close" class="size-9 shrink-0 grid place-items-center rounded-lg border border-line hover:bg-chip" aria-label="Tutup">✕</button>
        </div>
        @if($reopen)
            <div class="mx-6 mt-3 rounded-xl bg-bad-soft text-bad text-sm p-3"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <div class="px-6 py-4 flex flex-col gap-5">
            <label class="{{ $label }}">Nama ruangan
                <input name="name" id="rd-name" value="{{ $reopen ? old('name') : '' }}" required placeholder="Ruang F-212" class="{{ $field }}"></label>
            <label class="{{ $label }}">Gedung
                <select name="building_id" id="rd-building" class="{{ $field }}">
                    @foreach($buildings as $b)<option value="{{ $b->id }}" @selected($reopen && old('building_id') == $b->id)>{{ $b->name }}</option>@endforeach
                </select></label>
            <div class="grid grid-cols-2 gap-4">
                <label class="{{ $label }}">Kapasitas
                    <input type="number" name="capacity" id="rd-capacity" min="1" value="{{ $reopen ? old('capacity') : '' }}" required class="{{ $field }}"></label>
                <label class="{{ $label }}">Tipe ruangan
                    <select name="type" id="rd-type" class="{{ $field }}">
                        @foreach($types as $t)<option value="{{ $t }}" @selected($reopen && old('type') === $t)>{{ ucfirst($t) }}</option>@endforeach
                    </select></label>
            </div>
            <div class="{{ $label }}">
                <span class="font-mono text-[11px] text-muted">// FOTO RUANGAN (OPSIONAL)</span>
                <div id="rd-photo-wrap" class="hidden flex-col gap-2">
                    <img id="rd-photo" src="" alt="Foto ruangan" class="h-32 w-full object-cover rounded-lg border border-line">
                    <label class="flex items-center gap-2 text-[13px] font-normal"><input type="checkbox" name="remove_photo" value="1" class="size-4 accent-black"> Hapus foto (kartu kembali memakai tekstur)</label>
                </div>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:text-black file:font-semibold file:px-3 file:py-2">
                <span class="text-xs text-muted font-normal">JPG, PNG, atau WebP, maksimal 2 MB.</span>
            </div>
            <fieldset class="{{ $label }}"><legend class="mb-1.5">Fasilitas</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($facilities as $f)
                        <label class="cursor-pointer">
                            <input type="checkbox" class="peer sr-only rd-fac" name="facilities[]" value="{{ $f->id }}" @checked($reopen && in_array($f->id, old('facilities', [])))>
                            <span class="inline-block rounded-full border border-line bg-white text-muted text-[13px] font-medium px-3 py-1.5 peer-checked:bg-brand-soft peer-checked:text-ink peer-checked:border-ink">{{ $f->name }}</span>
                        </label>
                    @endforeach
                </div></fieldset>
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_active" id="rd-active" value="1" class="size-4 accent-black" @checked($reopen ? old('is_active') : true)> Ruangan aktif</label>
        </div>
        <div class="px-6 py-4 flex justify-end gap-2 bg-field">
            <button type="button" id="rd-cancel" class="h-10 px-4 rounded-lg border border-line bg-white text-sm font-semibold hover:bg-chip">Batal</button>
            <button class="h-10 px-5 rounded-lg bg-brand text-ink text-sm font-semibold border-l-[3px] border-ink">Simpan ruangan</button>
        </div>
    </form>
</dialog>
<script>
    (function () {
        var dlg = document.getElementById('room-dialog'), form = document.getElementById('room-form');
        if (!dlg || typeof dlg.showModal !== 'function') { return; }
        var ROOMS = @json($roomData);
        function $(id) { return document.getElementById(id); }
        function fill(id) {
            var r = id ? ROOMS[id] : null;
            $('rd-id').value = id || '';
            $('rd-method').value = id ? 'PUT' : 'POST';
            form.action = id ? form.dataset.update + '/' + id : form.dataset.store;
            $('rd-title').textContent = id ? 'Ubah ruangan' : 'Tambah ruangan';
            $('rd-tag').textContent = id ? '// Ubah ruangan' : '// Ruangan baru';
            $('rd-name').value = r ? r.name : '';
            if (r) { $('rd-building').value = r.building_id; $('rd-type').value = r.type; } else { $('rd-building').selectedIndex = 0; $('rd-type').selectedIndex = 0; }
            $('rd-capacity').value = r ? r.capacity : '';
            $('rd-active').checked = r ? r.active : true;
            document.querySelectorAll('.rd-fac').forEach(function (c) { c.checked = !!r && r.facilities.indexOf(+c.value) !== -1; });
            var hasPhoto = !!(r && r.photo);
            $('rd-photo-wrap').classList.toggle('hidden', !hasPhoto); $('rd-photo-wrap').classList.toggle('flex', hasPhoto);
            if (hasPhoto) { $('rd-photo').src = r.photo; }
            form.querySelector('[name=remove_photo]').checked = false;
            form.querySelector('[name=photo]').value = '';
        }
        function open(id) { fill(id); dlg.showModal(); $('rd-name').focus(); }
        document.querySelectorAll('[data-room-open]').forEach(function (b) {
            b.addEventListener('click', function (e) { e.preventDefault(); open(b.dataset.roomOpen || ''); });
        });
        function close() { dlg.close(); }
        $('rd-close').addEventListener('click', close); $('rd-cancel').addEventListener('click', close);
        dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });
        if (dlg.dataset.reopen) { dlg.showModal(); }
        var q = new URLSearchParams(location.search);
        if (q.has('tambah')) { open(''); } else if (q.get('ubah') && ROOMS[q.get('ubah')]) { open(q.get('ubah')); }
    })();
</script>
