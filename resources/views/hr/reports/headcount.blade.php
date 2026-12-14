@extends('layouts.app')

@section('content')
@include('hr.reports.tabs')
<div class="card">
    <p style="margin:0;"><strong>{{ $total }}</strong> colaboradores activos.</p>
</div>
<div class="pf-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:16px;">
    <div class="card" style="margin:0;">
        <h3 style="margin-top:0;">Por departamento y puesto</h3>
        <table class="table table-sm" style="width:100%;">
            <tbody>
                @foreach($byDepartment as $name => $positions)
                    <tr style="background:#f3f4f6;"><th>{{ $name }}</th><th style="text-align:right;">{{ $positions->sum() }}</th></tr>
                    @foreach($positions as $position => $count)
                        <tr><td style="padding-left:20px;">{{ $position }}</td><td style="text-align:right;">{{ $count }}</td></tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card" style="margin:0;">
        <h3 style="margin-top:0;">Por centro de costos</h3>
        <table class="table table-sm" style="width:100%;">
            <tbody>
                @foreach($byCostCenter as $name => $count)
                    <tr><td>{{ $name }}</td><td style="text-align:right;">{{ $count }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
