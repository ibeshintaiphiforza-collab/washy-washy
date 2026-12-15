@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-card title="Pelanggan Baru" subtitle="Kode pelanggan dibuat otomatis oleh sistem.">
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf

            @include('customers._form', [
                'customer' => $customer,
                'labelSimpan' => 'Simpan Pelanggan',
            ])
        </form>
    </x-card>
</div>
@endsection
