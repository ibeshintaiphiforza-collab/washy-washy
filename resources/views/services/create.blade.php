@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-card title="Layanan Baru" subtitle="Layanan aktif langsung muncul di halaman kasir.">
        <form method="POST" action="{{ route('services.store') }}">
            @csrf

            @include('services._form', [
                'service' => $service,
                'categories' => $categories,
                'labelSimpan' => 'Simpan Layanan',
            ])
        </form>
    </x-card>
</div>
@endsection
