@extends('layouts.app')

@section('title', 'Tambah Film')
@section('page_title', 'Tambah Film')
@section('page_subtitle', 'Tambahkan judul film baru ke dalam katalog pemantauan')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-[#E2E8F0] shadow-xs p-6">
    <form method="POST" action="{{ route('films.store') }}" class="space-y-5">
        @csrf
        @include('films._form', ['film' => null])
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('films.index') }}"
               class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
                Batal
            </a>
            <button type="submit"
                    class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25">
                Simpan Film
            </button>
        </div>
    </form>
</div>
@endsection
