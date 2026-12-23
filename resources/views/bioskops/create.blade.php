@extends('layouts.app')

@section('title', 'Tambah Bioskop')
@section('page_title', 'Tambah Bioskop')
@section('page_subtitle', 'Daftarkan lokasi bioskop baru ke dalam Direktori Bioskop')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-[#E2E8F0] shadow-xs p-6">
    <form method="POST" action="{{ route('bioskops.store') }}" class="space-y-5">
        @csrf
        @include('bioskops._form', ['bioskop' => null])
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('bioskops.index') }}"
               class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
                Batal
            </a>
            <button type="submit"
                    class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25">
                Simpan Bioskop
            </button>
        </div>
    </form>
</div>
@endsection
