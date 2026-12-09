@extends('layouts.app')

@section('content')
<div class="card" style="max-width:480px; margin:40px auto;">
    <h2 style="margin-top:0">Iniciar sesi&oacute;n</h2>
    <form method="POST" action="{{ route('login.post') }}" class="grid">
        @csrf
        <div>
            <label>Usuario</label>
            <input type="text" name="username" value="{{ old('username') }}" required>
        </div>
        <div>
            <label>Contrase&ntilde;a</label>
            <input type="password" name="password" required>
        </div>
        <label class="check-inline" style="margin:4px 0 8px;">
            <input type="checkbox" name="remember" value="1"> Recordarme
        </label>
        <div class="btn-row">
            <button class="btn btn-primary" type="submit" style="flex:1;">Iniciar sesi&oacute;n</button>
        </div>
    </form>
</div>
@endsection
