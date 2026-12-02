@extends('layouts.newapp')

@section('head')
<title>Attendance Evalution Report</title>
@endsection

@section('content')

<page-header title="Attendance Evalution Report"></page-header>

<div class="container-fluid px-3 px-md-4 py-3 m-0">
    <attendance-evalution-report from="{{ $from }}" to="{{ $to }}"></attendance-evalution-report>
</div>

@endsection