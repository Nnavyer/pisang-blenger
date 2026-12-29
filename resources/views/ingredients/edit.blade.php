@extends('layouts.app')

@section('title', 'Edit Bahan Baku - Pisang Blenger')
@section('page-title', 'Edit Bahan Baku')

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
                'action' => route('ingredients.update', $ingredient),
                'method' => 'PUT',
                'submitLabel' => 'Simpan Perubahan',
            ])
        </div>
    </div>
</div>
@endsection
