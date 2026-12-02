@extends('layouts.admin')
@section('title', 'Kelola Harga - NEP Admin')

@section('header')
<header class="mb-lg flex flex-col sm:flex-row justify-between items-start sm:items-center gap-md">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-on-surface">Kelola Harga</h2>
        <p class="font-body-md text-body-md text-secondary mt-xs">Atur tarif blok waktu dan potongan keanggotaan.</p>
    </div>
    <button type="submit" form="form-harga" class="w-full sm:w-auto bg-primary text-on-primary font-label-md text-label-md px-md py-sm rounded-DEFAULT shadow-sm hover:shadow-md transition-all">
        Simpan Perubahan
    </button>
</header>
@endsection

@section('content')
@php
    $hargaPagi = $hargas->where('blok_waktu', 'Pagi')->first()->harga ?? 0;
    $hargaSiang = $hargas->where('blok_waktu', 'Siang')->first()->harga ?? 0;
    $hargaSore = $hargas->where('blok_waktu', 'Sore')->first()->harga ?? 0;
    $hargaMalam = $hargas->where('blok_waktu', 'Malam')->first()->harga ?? 0;
    $potonganMember = $hargas->where('blok_waktu', 'Potongan Member')->first()->harga ?? 15000;
@endphp

<form id="form-harga" method="POST" action="{{ route('harga.massUpdate') }}">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-md">
        <section class="lg:col-span-8 bg-surface-container-lowest rounded-lg shadow-sm p-md flex flex-col border border-surface-container-highest">
            <div class="flex items-center gap-sm mb-md border-b border-surface-container-highest pb-sm">
                <span class="material-symbols-outlined text-primary" data-icon="payments">payments</span>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Pengaturan Harga Dasar</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
                <div class="flex flex-col gap-xs">
                    <label class="font-label-md text-label-md text-on-surface flex justify-between">
                        <span class="">Blok Pagi</span>
                        <span class="text-secondary font-label-sm text-label-sm font-normal">06:00 - 10:00</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-sm text-secondary font-body-md text-body-md">Rp</span>
                        <input name="harga_pagi" class="w-full pl-xl pr-sm py-sm bg-surface-bright border border-outline-variant rounded-DEFAULT font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" placeholder="0" type="number" value="{{ intval($hargaPagi) }}"/>
                    </div>
                </div>
                <div class="flex flex-col gap-xs">
                    <label class="font-label-md text-label-md text-on-surface flex justify-between">
                        <span class="">Blok Siang</span>
                        <span class="text-secondary font-label-sm text-label-sm font-normal">10:00 - 15:00</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-sm text-secondary font-body-md text-body-md">Rp</span>
                        <input name="harga_siang" class="w-full pl-xl pr-sm py-sm bg-surface-bright border border-outline-variant rounded-DEFAULT font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" placeholder="0" type="number" value="{{ intval($hargaSiang) }}"/>
                    </div>
                </div>
                <div class="flex flex-col gap-xs">
                    <label class="font-label-md text-label-md text-on-surface flex justify-between">
                        <span class="">Blok Sore</span>
                        <span class="text-secondary font-label-sm text-label-sm font-normal">15:00 - 18:00</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-sm text-secondary font-body-md text-body-md">Rp</span>
                        <input name="harga_sore" class="w-full pl-xl pr-sm py-sm bg-surface-bright border border-outline-variant rounded-DEFAULT font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" placeholder="0" type="number" value="{{ intval($hargaSore) }}"/>
                    </div>
                </div>
                <div class="flex flex-col gap-xs">
                    <label class="font-label-md text-label-md text-on-surface flex justify-between">
                        <span class="">Blok Malam</span>
                        <span class="text-secondary font-label-sm text-label-sm font-normal">18:00 - 23:00</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-sm text-secondary font-body-md text-body-md">Rp</span>
                        <input name="harga_malam" class="w-full pl-xl pr-sm py-sm bg-surface-bright border border-outline-variant rounded-DEFAULT font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" placeholder="0" type="number" value="{{ intval($hargaMalam) }}"/>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="lg:col-span-4 bg-surface-container-lowest rounded-lg shadow-sm p-md flex flex-col border border-surface-container-highest">
            <div class="flex items-center gap-sm mb-md border-b border-surface-container-highest pb-sm">
                <span class="material-symbols-outlined text-tertiary" data-icon="loyalty">loyalty</span>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Keanggotaan</h3>
            </div>
            <div class="flex flex-col gap-base">
                <p class="font-body-md text-body-md text-secondary">Atur nominal potongan harga per jam untuk pelanggan member.</p>
                <div class="flex flex-col gap-xs mt-sm">
                    <label class="font-label-md text-label-md text-on-surface">Potongan Member</label>
                    <div class="relative flex items-center">
                        <span class="absolute left-sm text-secondary font-body-md text-body-md">Rp</span>
                        <input name="diskon_member" class="w-full pl-xl pr-sm py-sm bg-surface-bright border border-outline-variant rounded-DEFAULT font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" placeholder="15000" type="number" value="{{ intval($potonganMember) }}"/>
                    </div>
                </div>
            </div>
        </section>
    </div>
</form>
@endsection
