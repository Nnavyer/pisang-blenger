@extends('layouts.app')

@section('title', 'Tambah Bahan Baku - Pisang Blenger')
@section('page-title', 'Tambah Bahan Baku')

@section('header-left')
    <a href="{{ route('ingredients.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mt-2 mb-4">
    <div class="card">
        <div class="card-body">
            @include('ingredients._form', [
                'action' => route('ingredients.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan Bahan',
            ])
        </div>
    </div>
</div>
@endsection
