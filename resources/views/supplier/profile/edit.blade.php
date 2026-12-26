@extends('layouts.app')

@section('title', 'Profil Usaha Pemasok')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Profil Usaha Pemasok</h1>
        <p class="text-sm text-gray-600 mt-1">Lengkapi data profil usaha pribadi, plasma, atau perusahaan kelapa sawit Anda.</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $supplier->status === 'active' ? 'bg-green-100 text-green-800' : ($supplier->status === 'inactive' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
            Status: {{ $supplier->status_label }}
        </span>
        <a href="{{ route('pemasok.dashboard') }}" class="px-4 py-2 border rounded text-sm hover:bg-gray-50">Kembali</a>
    </div>
</div>

@if ($supplier->status === 'inactive' && $supplier->deactivation_reason)
    <div class="mb-6 p-4 rounded bg-red-50 border border-red-200 text-red-800 text-sm">
        <strong>Pemberitahuan Penonaktifan:</strong> {{ $supplier->deactivation_reason }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 p-4 rounded bg-red-100 text-red-800 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('pemasok.profile.update') }}" class="space-y-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block mb-1 text-sm font-semibold" for="type">Tipe Pemasok *</label>
            <select name="type" id="type" class="w-full border rounded p-2.5 focus:ring-green-500 focus:border-green-500 @error('type') border-red-500 @enderror" required>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $supplier->type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="name">Nama Usaha / Petani *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $supplier->name) }}" class="w-full border rounded p-2.5 @error('name') border-red-500 @enderror" placeholder="Contoh: Bpk. Supardi / PT Sawit Makmur" required>
            @error('name') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="nik">NIK (Nomor Induk Kependudukan)</label>
            <input type="text" name="nik" id="nik" value="{{ old('nik', $supplier->nik) }}" class="w-full border rounded p-2.5 @error('nik') border-red-500 @enderror" placeholder="16 digit NIK">
            @error('nik') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="npwp">NPWP</label>
            <input type="text" name="npwp" id="npwp" value="{{ old('npwp', $supplier->npwp) }}" class="w-full border rounded p-2.5 @error('npwp') border-red-500 @enderror" placeholder="Nomor Pokok Wajib Pajak">
            @error('npwp') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="nib">NIB (Nomor Induk Berusaha)</label>
            <input type="text" name="nib" id="nib" value="{{ old('nib', $supplier->nib) }}" class="w-full border rounded p-2.5 @error('nib') border-red-500 @enderror" placeholder="Nomor Induk Berusaha">
            @error('nib') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="regency">Kabupaten / Kota</label>
            <input type="text" name="regency" id="regency" value="{{ old('regency', $supplier->regency) }}" class="w-full border rounded p-2.5 @error('regency') border-red-500 @enderror" placeholder="Contoh: Kampar / Siak">
            @error('regency') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="phone">Nomor Telepon / WhatsApp</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $supplier->phone) }}" class="w-full border rounded p-2.5 @error('phone') border-red-500 @enderror" placeholder="08xxxxxxxxxx">
            @error('phone') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-1 text-sm font-semibold" for="email">Email Kontak</label>
            <input type="email" id="email" value="{{ auth()->user()->email }}" class="w-full border rounded p-2.5 bg-gray-100 text-gray-600 cursor-not-allowed" readonly disabled>
            <p class="mt-1 text-xs text-gray-500">
                Email usaha mengikuti email akun login Anda.
                <a href="{{ route('profile.edit') }}" class="text-green-700 underline font-semibold hover:text-green-900">Ubah di profil akun</a>
            </p>
        </div>

        <div class="md:col-span-2">
            <label class="block mb-1 text-sm font-semibold" for="address">Alamat Lengkap Usaha / Domisili</label>
            <textarea name="address" id="address" rows="3" class="w-full border rounded p-2.5 @error('address') border-red-500 @enderror" placeholder="Alamat jalan, desa, kecamatan...">{{ old('address', $supplier->address) }}</textarea>
            @error('address') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex items-center gap-3 pt-4 border-t">
        <button type="submit" class="bg-green-700 text-white px-5 py-2.5 rounded font-semibold hover:bg-green-800 transition">
            Simpan Perubahan
        </button>
        <a href="{{ route('pemasok.dashboard') }}" class="px-5 py-2.5 border rounded font-semibold text-gray-700 hover:bg-gray-50">
            Batal
        </a>
    </div>
</form>
@endsection
