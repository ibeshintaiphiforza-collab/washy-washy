@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-card title="Pengguna Baru" subtitle="Tentukan role untuk mengatur hak aksesnya.">
        <form method="POST" action="{{ route('users.store') }}">
            @csrf

            @include('users._form', [
                'user' => $user,
                'roles' => $roles,
                'outlets' => $outlets,
                'labelSimpan' => 'Simpan Pengguna',
            ])
        </form>
    </x-card>
</div>
@endsection
