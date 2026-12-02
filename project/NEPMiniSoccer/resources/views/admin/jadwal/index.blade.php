@extends('layouts.admin')
@section('title', 'Kelola Jadwal Harian - NEP Admin')

@section('header')
<header class="mb-lg flex flex-col sm:flex-row justify-between items-start sm:items-center gap-md">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-on-surface">Kelola Jadwal Harian</h2>
        <p class="font-body-md text-body-md text-secondary mt-xs">Pantau dan kelola jadwal lapangan untuk tanggal tertentu secara langsung.</p>
    </div>
    <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
        <button type="submit" form="form-update-jadwal" class="w-full sm:w-auto bg-primary text-on-primary font-label-md text-label-md px-md py-sm rounded-DEFAULT shadow-sm hover:shadow-md transition-all">
            Simpan Perubahan
        </button>
        <a href="{{ route('jadwal.delete-page') }}" class="w-full sm:w-auto bg-error-container text-on-error-container font-label-md text-label-md px-md py-sm rounded-DEFAULT shadow-sm hover:shadow-md transition-all text-center flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-[18px]">delete</span>
            Hapus Jadwal
        </a>
    </div>
</header>
@endsection

@section('content')
<section class="bg-surface-container-lowest rounded-lg shadow-sm p-md flex flex-col border border-surface-container-highest">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-md border-b border-surface-container-highest pb-sm gap-sm">
        <div class="flex items-center gap-sm">
            <span class="material-symbols-outlined text-primary" data-icon="event_note">event_note</span>
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Jadwal Tanggal: {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</h3>
        </div>
        
        <!-- Filter Tanggal -->
        <form method="GET" action="{{ route('jadwal.index') }}" class="flex flex-col sm:flex-row items-center gap-2">
            <label class="font-label-sm text-secondary whitespace-nowrap">Pilih Tanggal:</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="px-3 py-1.5 bg-surface-bright border border-outline-variant rounded font-body-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
        </form>
    </div>

    <p class="font-body-md text-body-md text-secondary mb-md">Nyalakan sakelar untuk membuka jadwal pada jam tersebut. Matikan sakelar untuk menutup/menghapus jadwal. Jam yang sudah di-<span class="font-bold text-error">booking</span> tidak dapat dimatikan.</p>

    <form id="form-update-jadwal" method="POST" action="{{ route('jadwal.updateDaily') }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-md">
            @foreach($hargas as $slot)
                @if($slot->blok_waktu !== 'Potongan Member')
                @php
                    $jadwalExists = isset($jadwals[$slot->id_harga]);
                    $isBooked = $jadwalExists && $jadwals[$slot->id_harga]->status_jadwal === 'Terbooking';
                @endphp
                
                <div class="border {{ $isBooked ? 'border-error-container bg-error-container/20' : 'border-surface-container-highest bg-surface-bright' }} rounded-DEFAULT p-sm flex items-center justify-between transition-colors">
                    <div class="flex flex-col">
                        <span class="font-label-md text-label-md text-on-surface flex items-center gap-1">
                            {{ \Carbon\Carbon::parse($slot->jam_mulai)->format('H:i') }} - {{ \Carbon\Carbon::parse($slot->jam_selesai)->format('H:i') }}
                            @if($isBooked)
                                <span class="material-symbols-outlined text-[14px] text-error">lock</span>
                            @endif
                        </span>
                        <div class="flex items-center gap-2">
                            <span class="font-label-sm text-label-sm text-secondary">{{ $slot->blok_waktu }}</span>
                            @if($isBooked)
                                <span class="text-[10px] font-bold text-error bg-error-container px-1 py-0.5 rounded">TERBOOKING</span>
                            @endif
                        </div>
                    </div>
                    
                    @if($isBooked)
                        <!-- Jika Terbooking, checkbox disabled tapi tetap true agar warnanya hijau mati -->
                        <label class="relative inline-flex items-center cursor-not-allowed opacity-70">
                            <input name="id_harga[]" type="hidden" value="{{ $slot->id_harga }}" />
                            <input class="sr-only peer" type="checkbox" checked disabled/>
                            <div class="w-11 h-6 bg-surface-variant rounded-full peer peer-checked:bg-primary-container peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all shadow-inner"></div>
                        </label>
                    @elseif(!$jadwalExists)
                        <!-- Jika Belum Dibuat, checkbox disabled dan klik menampilkan alert -->
                        <div class="relative inline-flex items-center cursor-pointer opacity-40" onclick="openAlertModal('Jadwal untuk jam ini belum dibuat. Silakan gunakan menu Tambah Jadwal terlebih dahulu.')">
                            <input class="sr-only peer" type="checkbox" disabled/>
                            <div class="w-11 h-6 bg-surface-variant rounded-full peer peer-focus:ring-2 peer-focus:ring-primary-fixed-dim peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all shadow-inner"></div>
                        </div>
                    @else
                        <!-- Toggles Normal (Hanya mengubah Tersedia <-> Tutup) -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input name="id_harga[]" class="sr-only peer slot-chk" type="checkbox" value="{{ $slot->id_harga }}" {{ $jadwals[$slot->id_harga]->status_jadwal === 'Tersedia' ? 'checked' : '' }}/>
                            <div class="w-11 h-6 bg-surface-variant rounded-full peer peer-focus:ring-2 peer-focus:ring-primary-fixed-dim peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-container shadow-inner"></div>
                        </label>
                    @endif
                </div>
                @endif
            @endforeach
        </div>
    </form>
</section>

<!-- Modal Peringatan -->
<div id="alert-modal" class="fixed inset-0 bg-[#191c1d]/60 backdrop-blur-sm z-[110] hidden items-center justify-center p-4 transition-opacity duration-300">
    <div class="bg-surface-container-lowest rounded-xl max-w-sm w-full p-6 shadow-xl border border-surface-variant relative transform scale-95 transition-transform duration-300" id="alert-modal-card">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-secondary">info</span>
            </div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Peringatan</h3>
        </div>
        
        <p id="alert-message" class="font-body-md text-body-md text-secondary mb-6">
            Pesan peringatan di sini.
        </p>

        <button type="button" onclick="closeAlertModal()" class="w-full bg-primary text-on-primary font-label-md text-label-md py-3 rounded-lg shadow-sm hover:shadow-md transition-all">
            Mengerti
        </button>
    </div>
</div>

<script>
    function openAlertModal(message) {
        document.getElementById('alert-message').innerText = message;
        const modal = document.getElementById('alert-modal');
        const card = document.getElementById('alert-modal-card');
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            card.classList.replace('scale-95', 'scale-100');
        }, 10);
    }

    function closeAlertModal() {
        const modal = document.getElementById('alert-modal');
        const card = document.getElementById('alert-modal-card');
        
        card.classList.replace('scale-100', 'scale-95');
        setTimeout(() => {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }, 200);
    }

    // Klik di luar modal untuk menutup
    document.addEventListener('click', function(event) {
        if (event.target.id === 'alert-modal') {
            closeAlertModal();
        }
    });
</script>

@endsection
