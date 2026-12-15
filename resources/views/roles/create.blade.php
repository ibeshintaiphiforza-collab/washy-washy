@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-card title="Role Baru" subtitle="Centang permission yang boleh dipakai role ini.">
        <form method="POST" action="{{ route('roles.store') }}">
            @csrf

            @include('roles._form', [
                'role' => $role,
                'grupPermission' => $grupPermission,
                'terpilih' => [],
                'labelSimpan' => 'Simpan Role',
            ])
        </form>
    </x-card>
</div>
@endsection
