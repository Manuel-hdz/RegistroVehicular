@extends('layouts.app')

@php($isNew = ! $supplier->exists)

@section('content')
<form method="POST" action="{{ $isNew ? route('suppliers.store') : route('suppliers.update', $supplier) }}" class="grid">
    @csrf
    @unless($isNew) @method('PUT') @endunless

    <div class="card">
        <h2 style="margin-top:0;">{{ $isNew ? 'Nuevo proveedor' : 'Editar proveedor' }}</h2>
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="grid grid-3">
            <div>
                <label for="rfc">RFC</label>
                <input id="rfc" name="rfc" value="{{ old('rfc', $supplier->rfc) }}" required maxlength="13" style="text-transform:uppercase;">
            </div>
            <div style="grid-column: span 2;">
                <label for="business_name">Razón social</label>
                <input id="business_name" name="business_name" value="{{ old('business_name', $supplier->business_name) }}" required maxlength="150">
            </div>
            <div>
                <label for="contact_name">Contacto</label>
                <input id="contact_name" name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="120">
            </div>
            <div>
                <label for="phone">Teléfono</label>
                <input id="phone" name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="30">
            </div>
            <div>
                <label for="phone_alt">Teléfono 2</label>
                <input id="phone_alt" name="phone_alt" value="{{ old('phone_alt', $supplier->phone_alt) }}" maxlength="30">
            </div>
            <div>
                <label for="email">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email', $supplier->email) }}" maxlength="120">
            </div>
            <div>
                <label for="email_alt">Correo 2</label>
                <input id="email_alt" type="email" name="email_alt" value="{{ old('email_alt', $supplier->email_alt) }}" maxlength="120">
            </div>
            <div>
                <label for="supplies">Materiales / servicios</label>
                <input id="supplies" name="supplies" value="{{ old('supplies', $supplier->supplies) }}" maxlength="255">
            </div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Datos bancarios</h3>
        @php($bank = old('bank', $supplier->bank))
        <div class="grid grid-3">
            <div>
                <label for="bank">Banco</label>
                <select id="bank" name="bank" onchange="document.getElementById('accountField').hidden = this.value !== '{{ \App\Models\Supplier::BBVA }}'; document.getElementById('clabeField').hidden = this.value === '' || this.value === '{{ \App\Models\Supplier::BBVA }}';">
                    <option value="">Sin datos bancarios</option>
                    @foreach(\App\Models\Supplier::BANKS as $option)
                        <option value="{{ $option }}" @selected($bank === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div id="accountField" @if($bank !== \App\Models\Supplier::BBVA) hidden @endif>
                <label for="account_number">Número de cuenta (10 dígitos)</label>
                <input id="account_number" name="account_number" value="{{ old('account_number', $supplier->account_number) }}" inputmode="numeric" maxlength="10" pattern="\d{10}">
            </div>
            <div id="clabeField" @if(blank($bank) || $bank === \App\Models\Supplier::BBVA) hidden @endif>
                <label for="clabe">CLABE interbancaria (18 dígitos)</label>
                <input id="clabe" name="clabe" value="{{ old('clabe', $supplier->clabe) }}" inputmode="numeric" maxlength="18" pattern="\d{18}">
            </div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Domicilio</h3>
        <div class="grid grid-3">
            <div>
                <label for="street">Calle</label>
                <input id="street" name="street" value="{{ old('street', $supplier->street) }}" maxlength="100">
            </div>
            <div>
                <label for="exterior_number">Número exterior</label>
                <input id="exterior_number" name="exterior_number" value="{{ old('exterior_number', $supplier->exterior_number) }}" maxlength="20">
            </div>
            <div>
                <label for="interior_number">Número interior</label>
                <input id="interior_number" name="interior_number" value="{{ old('interior_number', $supplier->interior_number) }}" maxlength="20">
            </div>
            <div>
                <label for="neighborhood">Colonia</label>
                <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $supplier->neighborhood) }}" maxlength="100">
            </div>
            <div>
                <label for="postal_code">C.P.</label>
                <input id="postal_code" name="postal_code" value="{{ old('postal_code', $supplier->postal_code) }}" maxlength="10">
            </div>
            <div>
                <label for="city">Ciudad</label>
                <input id="city" name="city" value="{{ old('city', $supplier->city) }}" maxlength="80">
            </div>
            <div>
                <label for="state">Estado</label>
                <input id="state" name="state" value="{{ old('state', $supplier->state) }}" maxlength="80">
            </div>
        </div>
    </div>

    <div class="card">
        <label for="notes">Observaciones</label>
        <textarea id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $supplier->notes) }}</textarea>
        <div style="display:flex; gap:24px; margin-top:12px; flex-wrap:wrap;">
            <label style="display:inline-flex; gap:8px; align-items:center; text-transform:none;">
                <input type="checkbox" name="is_critical" value="1" @checked(old('is_critical', $supplier->is_critical))> Proveedor crítico
            </label>
            <label style="display:inline-flex; gap:8px; align-items:center; text-transform:none;">
                <input type="checkbox" name="active" value="1" @checked(old('active', $supplier->active))> Activo
            </label>
        </div>
        <div style="display:flex; gap:8px; margin-top:16px;">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn btn-secondary" href="{{ route('suppliers.index') }}">Cancelar</a>
        </div>
    </div>
</form>
@endsection
