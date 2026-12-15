@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-card title="Ubah Pelanggan" :subtitle="$customer->name.' · '.$customer->code">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')

            @include('customers._form', [
                'customer' => $customer,
                'labelSimpan' => 'Simpan Perubahan',
            ])
        </form>
    </x-card>
</div>
@endsection
