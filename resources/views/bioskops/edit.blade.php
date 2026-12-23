@extends('layouts.app')

@section('title', 'Edit Bioskop')
@section('page_title', 'Edit Bioskop')
@section('page_subtitle', 'Perbarui informasi lokasi, zona waktu, dan kapasitas studio default')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-[#E2E8F0] shadow-xs p-6">
    <form method="POST" action="{{ route('bioskops.update', $bioskop) }}" class="space-y-5">
        @csrf @method('PUT')
        @include('bioskops._form')
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('bioskops.index') }}"
               class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
                Batal
            </a>
            <button type="submit"
                    class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
