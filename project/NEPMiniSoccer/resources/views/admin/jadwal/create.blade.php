@extends('layouts.admin')
@section('title', 'Tambah Jadwal - NEP Admin')

@section('header')
<header class="mb-lg flex flex-col sm:flex-row justify-between items-start sm:items-center gap-md">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-on-surface">Tambah Jadwal</h2>
        <p class="font-body-md text-body-md text-secondary mt-xs">Pilih tanggal dan tentukan jam operasional untuk membuka lapangan.</p>
    </div>
    <button type="submit" form="form-tambah-jadwal" class="w-full sm:w-auto bg-primary text-on-primary font-label-md text-label-md px-md py-sm rounded-DEFAULT shadow-sm hover:shadow-md transition-all">
        Simpan Jadwal
    </button>
</header>
@endsection

@section('content')
<form id="form-tambah-jadwal" method="POST" action="{{ route('jadwal.storeGenerate') }}">
    @csrf
    <section class="bg-surface-container-lowest rounded-lg shadow-sm p-md flex flex-col border border-surface-container-highest mt-base">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-md border-b border-surface-container-highest pb-sm gap-sm">
            <div class="flex items-center gap-sm">
                <span class="material-symbols-outlined text-primary" data-icon="calendar_add_on">calendar_add_on</span>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Tentukan Jam Buka</h3>
            </div>
            
            <div class="flex flex-col sm:flex-row items-center gap-4 w-full sm:w-auto">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="font-label-sm text-secondary whitespace-nowrap">Mulai:</label>
                    <input type="date" name="tanggal_mulai" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="px-3 py-1.5 bg-surface-bright border border-outline-variant rounded font-body-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="font-label-sm text-secondary whitespace-nowrap">Sampai:</label>
                    <input type="date" name="tanggal_selesai" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="px-3 py-1.5 bg-surface-bright border border-outline-variant rounded font-body-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                </div>
            </div>
        </div>
        
        <div class="flex justify-between items-center mb-md">
            <p class="font-body-md text-body-md text-secondary">Gunakan sakelar di bawah untuk memilih jam mana saja yang akan dibuka pada tanggal yang dipilih. Jam yang tidak diaktifkan tidak akan dibuatkan jadwal.</p>
            <button type="button" onclick="document.querySelectorAll('.slot-chk').forEach(c => c.checked = true)" class="text-primary text-sm font-bold hover:underline shrink-0 ml-4">Pilih Semua</button>
        </div>

        @if($errors->has('id_harga'))
            <div class="mb-4 text-error text-sm font-bold">{{ $errors->first('id_harga') }}</div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-md">
            @foreach($hargas as $slot)
                @if($slot->blok_waktu !== 'Potongan Member')
                <div class="border border-surface-container-highest rounded-DEFAULT p-sm flex items-center justify-between bg-surface-bright">
                    <div class="flex flex-col">
                        <span class="font-label-md text-label-md text-on-surface">{{ \Carbon\Carbon::parse($slot->jam_mulai)->format('H:i') }} - {{ \Carbon\Carbon::parse($slot->jam_selesai)->format('H:i') }}</span>
                        <span class="font-label-sm text-label-sm text-secondary">{{ $slot->blok_waktu }}</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input name="id_harga[]" class="sr-only peer slot-chk" type="checkbox" value="{{ $slot->id_harga }}"/>
                        <div class="w-11 h-6 bg-surface-variant rounded-full peer peer-focus:ring-2 peer-focus:ring-primary-fixed-dim peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-container shadow-inner"></div>
                    </label>
                </div>
                @endif
            @endforeach
        </div>
    </section>
</form>
@endsection
