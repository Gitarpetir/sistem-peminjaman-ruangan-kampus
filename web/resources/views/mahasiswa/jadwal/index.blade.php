@extends('layouts.app')

@section('title', 'Jadwal & Kalender Ruangan')
@section('header', 'Jadwal & Kalender Ruangan')
@section('subheader', 'Seluruh jadwal perkuliahan, praktikum, perubahan sementara, dan peminjaman disetujui (WITA)')

@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $isPjAktif = $isPj ?? (
        $user
        && (
            (method_exists($user, 'isPjAktif') && $user->isPjAktif())
            || (method_exists($user, 'penugasanPjAktif') && $user->penugasanPjAktif()->exists())
        )
    );

    $actionUrl = Route::has('mahasiswa.jadwal.index') ? route('mahasiswa.jadwal.index') : url('/mahasiswa/jadwal');
    $bookingUrl = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : url('/mahasiswa/peminjaman');
@endphp

@section('content')
    <x-schedule-calendar
        :action-url="$actionUrl"
        :booking-url="$bookingUrl"
        :ruangans="$ruangans ?? []"
        :mata-kuliahs="$mataKuliahs ?? []"
        :events="$events ?? []"
        :view-mode="$viewMode ?? 'harian'"
        :selected-date="$selectedDate ?? null"
        :read-only="false"
        :show-my-courses-filter="$isPjAktif"
    />
@endsection
