@extends('layouts.app')

@section('content')
@include('hr.reports.tabs')
@php
    $months = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
@endphp
<div class="card">
    <form method="GET" style="display:flex; gap:10px; align-items:flex-end;">
        <div>
            <label>Mes</label>
            <select name="mes">@foreach($months as $number => $name)<option value="{{ $number }}" @selected($month === $number)>{{ $name }}</option>@endforeach</select>
        </div>
        <button class="btn btn-outline-primary" type="submit">Consultar</button>
    </form>
</div>
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:16px;">
    <div class="card" style="margin:0;">
        <h3 style="margin-top:0;"><i class="bi bi-gift"></i> Cumpleaños de {{ mb_strtolower($months[$month]) }} ({{ $birthdays->count() }})</h3>
        <table class="table table-sm" style="width:100%;">
            <tbody>
                @forelse($birthdays as $person)
                    <tr><td style="width:40px;">{{ $person->birth_date->day }}</td><td><a href="{{ route('personnel.index', ['personnel_id' => $person->id]) }}">{{ $person->full_name }}</a></td><td>{{ $person->department }}</td><td style="text-align:right;">{{ now()->year - $person->birth_date->year }} años</td></tr>
                @empty
                    <tr><td style="color:#6b7280;">Sin cumpleaños este mes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card" style="margin:0;">
        <h3 style="margin-top:0;"><i class="bi bi-award"></i> Aniversarios de ingreso ({{ $anniversaries->count() }})</h3>
        <table class="table table-sm" style="width:100%;">
            <tbody>
                @forelse($anniversaries as $person)
                    <tr><td style="width:40px;">{{ $person->hire_date->day }}</td><td><a href="{{ route('personnel.index', ['personnel_id' => $person->id]) }}">{{ $person->full_name }}</a></td><td>{{ $person->department }}</td><td style="text-align:right;">{{ trans_choice(':count año|:count años', now()->year - $person->hire_date->year) }}</td></tr>
                @empty
                    <tr><td style="color:#6b7280;">Sin aniversarios este mes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
