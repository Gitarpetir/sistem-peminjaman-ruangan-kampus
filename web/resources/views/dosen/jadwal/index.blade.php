@extends('layouts.app')

@section('title', 'Kalender Jadwal Ruangan')
@section('header', 'Kalender Jadwal Ruangan')
@section('subheader', 'Akses hanya baca untuk memantau jadwal perkuliahan, praktikum, dan perubahannya (WITA)')

@php
    use Illuminate\Support\Facades\Route;

    $actionUrl = Route::has('dosen.jadwal.index') ? route('dosen.jadwal.index') : url('/dosen/jadwal');
@endphp

@section('content')
    @isset($events)
        <x-schedule-calendar
            :action-url="$actionUrl"
            :ruangans="$ruangans ?? []"
            :mata-kuliahs="$mataKuliahs ?? []"
            :events="$events ?? []"
            :view-mode="$viewMode ?? 'harian'"
            :selected-date="$selectedDate ?? null"
            :read-only="true"
            :show-my-courses-filter="false"
        />
    @else
        <x-alert type="info" :dismissible="false">Data jadwal belum tersedia. Ketersediaan ruangan belum dapat ditentukan.</x-alert>
    @endisset
@endsection
