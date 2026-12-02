@extends('layouts.newapp')

@section('head')
    <title>Dashboard Overview | SalaryManager</title>
@endsection

@section('content')

    <page-header title="Overview"></page-header>

    <div class="container-fluid px-3 px-md-4 py-3">
        <admin-dashboard :payload='@json($dashboardPayload, JSON_HEX_APOS | JSON_HEX_QUOT)'></admin-dashboard>
    </div>

@endsection
