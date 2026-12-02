@extends('layouts.admin')
@section('title', 'Hapus Jadwal - NEP Admin')

@section('header')
<header class="mb-lg flex flex-col sm:flex-row justify-between items-start sm:items-center gap-md">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-on-surface">Hapus Jadwal</h2>
        <p class="font-body-md text-body-md text-secondary mt-xs">Hapus jadwal lapangan yang tidak lagi dibutuhkan secara permanen.</p>
    </div>
    <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
        <a href="{{ route('jadwal.index') }}" class="w-full sm:w-auto px-4 py-2 border border-surface-variant rounded-lg text-secondary font-label-md hover:bg-surface-variant transition-colors text-center">
            Kembali
        </a>
        <button type="button" onclick="openConfirmModal()" class="w-full sm:w-auto bg-error text-on-error font-label-md text-label-md px-md py-sm rounded-DEFAULT shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-[18px]">delete_forever</span> Hapus Terpilih
        </button>
    </div>
</header>
@endsection

@section('content')
<section class="bg-surface-container-lowest rounded-lg shadow-sm p-md flex flex-col border border-surface-container-highest mt-base">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-md border-b border-surface-container-highest pb-sm gap-sm">
        <div class="flex items-center gap-sm">
            <span class="material-symbols-outlined text-error" data-icon="delete">delete</span>
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Pilih Jadwal untuk Dihapus</h3>
        </div>
        
        <!-- Filter Tanggal -->
        <form method="GET" action="{{ route('jadwal.delete-page') }}" class="flex flex-col sm:flex-row items-center gap-2">
            <label class="font-label-sm text-secondary whitespace-nowrap">Pilih Tanggal:</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="px-3 py-1.5 bg-surface-bright border border-outline-variant rounded font-body-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
        </form>
    </div>

    <div class="flex justify-between items-center mb-md">
        <p class="font-body-md text-body-md text-secondary">Centang kotak pada jam di bawah ini lalu klik tombol Hapus Terpilih. Jadwal yang sudah ter-booking tidak dapat dihapus.</p>
        <button type="button" onclick="document.querySelectorAll('.slot-chk:not(:disabled)').forEach(c => c.checked = true)" class="text-error text-sm font-bold hover:underline shrink-0 ml-4">Pilih Semua</button>
    </div>

    <form id="form-hapus-jadwal" method="POST" action="{{ route('jadwal.delete-mass') }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            @php $hasJadwal = false; @endphp
            
            @foreach($hargas as $slot)
                @if($slot->blok_waktu !== 'Potongan Member')
                @php
                    $jadwalExists = isset($jadwals[$slot->id_harga]);
                    $isBooked = $jadwalExists && $jadwals[$slot->id_harga]->status_jadwal === 'Terbooking';
                @endphp
                
                @if($jadwalExists)
                    @php $hasJadwal = true; @endphp
                    <label class="flex items-center gap-2 p-2 border {{ $isBooked ? 'border-surface-variant bg-surface-bright cursor-not-allowed opacity-50' : 'border-surface-container-highest bg-surface-container-lowest hover:bg-error-container/20 cursor-pointer' }} rounded transition-colors">
                        @if($isBooked)
                            <input type="checkbox" disabled class="w-4 h-4 text-secondary bg-surface-bright border-surface-variant rounded">
                        @else
                            <input type="checkbox" name="id_harga[]" value="{{ $slot->id_harga }}" class="slot-chk w-4 h-4 text-error bg-surface-bright border-surface-variant rounded focus:ring-error focus:ring-2">
                        @endif
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-on-surface">{{ \Carbon\Carbon::parse($slot->jam_mulai)->format('H:i') }}</span>
                            <span class="text-[10px] text-secondary uppercase">{{ $isBooked ? 'TERBOOKING' : $jadwals[$slot->id_harga]->status_jadwal }}</span>
                        </div>
                    </label>
                @endif
                
                @endif
            @endforeach
        </div>
        
        @if(!$hasJadwal)
            <div class="text-center py-md">
                <span class="material-symbols-outlined text-secondary text-4xl mb-2">event_busy</span>
                <p class="text-secondary font-body-md">Tidak ada jadwal yang dibuat pada tanggal ini.</p>
            </div>
        @endif
    </form>
</section>

<!-- Modal Konfirmasi Hapus -->
<div id="confirm-modal" class="fixed inset-0 bg-[#191c1d]/60 backdrop-blur-sm z-[100] hidden items-center justify-center p-4 transition-opacity duration-300">
    <div class="bg-surface-container-lowest rounded-xl max-w-md w-full p-6 shadow-xl border border-surface-variant relative transform scale-95 transition-transform duration-300" id="confirm-modal-card">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-error-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-error">warning</span>
            </div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Konfirmasi Penghapusan</h3>
        </div>
        
        <p class="font-body-md text-body-md text-secondary mb-6">
            Apakah Anda yakin ingin menghapus jadwal-jadwal terpilih secara permanen? Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
            <button type="button" onclick="submitForm()" class="w-full sm:w-1/2 bg-error hover:bg-error/90 text-on-error font-label-md text-label-md py-3 rounded-lg shadow-sm transition-all">
                Ya, Hapus
            </button>
            <button type="button" onclick="closeModal()" class="w-full sm:w-1/2 bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md py-3 rounded-lg transition-colors">
                Batal
            </button>
        </div>
    </div>
</div>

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
    function openConfirmModal() {
        // Cek apakah ada jadwal yang dipilih
        const checkboxes = document.querySelectorAll('.slot-chk:checked');
        if (checkboxes.length === 0) {
            openAlertModal('Silakan centang minimal satu jadwal yang ingin dihapus.');
            return;
        }

        const modal = document.getElementById('confirm-modal');
        const card = document.getElementById('confirm-modal-card');
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            card.classList.replace('scale-95', 'scale-100');
        }, 10);
    }

    function closeModal() {
        const modal = document.getElementById('confirm-modal');
        const card = document.getElementById('confirm-modal-card');
        
        card.classList.replace('scale-100', 'scale-95');
        setTimeout(() => {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }, 200);
    }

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

    function submitForm() {
        document.getElementById('form-hapus-jadwal').submit();
    }

    // Klik di luar modal untuk menutup
    document.addEventListener('click', function(event) {
        if (event.target.id === 'confirm-modal') {
            closeModal();
        }
        if (event.target.id === 'alert-modal') {
            closeAlertModal();
        }
    });
</script>

@endsection
