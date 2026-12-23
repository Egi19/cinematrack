@extends('layouts.app')
@section('title', 'Edit Rekap Penonton')

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-lg shadow p-6">
    <h1 class="text-xl font-bold mb-4">Edit Data Penonton</h1>

    <form method="POST" action="{{ route('rekaps.update', $rekap) }}" class="space-y-4">
        @csrf
        @method('PUT')
        @include('rekaps._form')
        <div class="flex gap-2">
            <button class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded font-semibold">Update</button>
            <a href="{{ route('rekaps.index') }}" class="px-4 py-2 rounded border">Batal</a>
        </div>
    </form>
</div>
@endsection
