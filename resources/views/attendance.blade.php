@extends('layouts.newapp')

@section('head')
<title>Attendance</title>
@endsection

@section('content')

<page-header title="Attendance"></page-header>

<div class="container-fluid px-3 px-md-4 py-2 m-0">
    <employee-attendance
        today="{{ $today }}"
        month="{{ $month }}"
        :locations="{{ $locations }}"
        :departments="{{ $departments }}">
    </employee-attendance>
</div>

@endsection