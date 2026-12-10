@extends('layouts.app')
@section('title', 'Alterar perfil')
@section('content')
<div class="module-page">
    <h1>Alterar perfil</h1>
    <p>{{ $user->name }} — {{ $user->email }}</p>
    <form method="POST" action="{{ route('users.role.update', $user) }}">
        @csrf @method('PUT')
        <p><label for="role">Perfil</label><select name="role" id="role" required>
            <option value="operator" @selected(old('role', $user->role) === 'operator')>Operador</option>
            <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador</option>
        </select></p>
        <p><label for="current_password">Confirme sua senha</label><input type="password" name="current_password" id="current_password" autocomplete="current-password" required></p>
        <button type="submit">Salvar perfil</button>
        <a href="{{ route('users.index') }}">Cancelar</a>
    </form>
</div>
@endsection
