@php($dataNasabah = $nasabah ?? null)

@if($errors->any())
    <div class="alert alert-danger">
        <p class="font-weight-bold mb-1">Periksa kembali data berikut:</p>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if($editing)
        @method('PUT')
    @endif

    <div class="form-group">
        <label for="kategori">Kategori Nasabah</label>
        <select id="kategori" name="kategori" class="form-control" required>
            <option value="siswa" {{ old('kategori', $dataNasabah?->kategori ?? 'siswa') === 'siswa' ? 'selected' : '' }}>Siswa</option>
            <option value="guru" {{ old('kategori', $dataNasabah?->kategori ?? 'siswa') === 'guru' ? 'selected' : '' }}>Guru</option>
        </select>
        @error('kategori')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <div class="form-group">
        <label for="nis">NIS siswa / NIP atau nomor identitas guru</label>
        <input id="nis" type="text" name="nis" class="form-control" value="{{ old('nis', $dataNasabah?->nis) }}" maxlength="255" required>
        <small class="form-text text-muted">Nomor identitas harus unik untuk setiap nasabah.</small>
        @error('nis')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <div class="form-group">
        <label for="nama">Nama lengkap</label>
        <input id="nama" type="text" name="nama" class="form-control" value="{{ old('nama', $dataNasabah?->nama) }}" maxlength="255" required>
        @error('nama')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <div class="form-group">
        <label for="kelas">Kelas <span class="text-muted">(wajib untuk siswa, opsional untuk guru)</span></label>
        <input id="kelas" type="text" name="kelas" class="form-control" value="{{ old('kelas', $dataNasabah?->kelas) }}" maxlength="30">
        @error('kelas')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <div class="form-group">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" class="form-control" rows="3">{{ old('alamat', $dataNasabah?->alamat) }}</textarea>
        @error('alamat')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <div class="form-group">
        <label for="no_hp">Nomor HP <span class="text-muted">(opsional)</span></label>
        <input id="no_hp" type="tel" name="no_hp" class="form-control" value="{{ old('no_hp', $dataNasabah?->no_hp) }}" maxlength="20">
        @error('no_hp')<small class="text-danger">{{ $message }}</small>@enderror
    </div>

    <button type="submit" class="btn btn-primary" {{ ! $editing && empty($setoranAwal) ? 'disabled' : '' }}>{{ $submitLabel }}</button>
    <a href="{{ $backUrl }}" class="btn btn-secondary">Kembali</a>
</form>
