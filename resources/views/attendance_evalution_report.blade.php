@extends('layouts.newapp')

@section('head')
<title>Attendance Evalution Report</title>
@endsection

@section('content')

<div class="evaluation-viewport-shell">
    <page-header title="Attendance Evalution Report"></page-header>

    <div class="evaluation-viewport-body container-fluid px-3 px-md-4 py-3 m-0">
        <attendance-evalution-report from="{{ $from }}" to="{{ $to }}"></attendance-evalution-report>
    </div>
</div>

<style>
    .evaluation-viewport-shell {
        display: flex;
        flex-direction: column;
        min-height: calc(100vh - 62px);
        min-height: calc(100dvh - 62px);
    }
    .evaluation-viewport-body {
        flex: 1 1 auto;
        min-height: 0;
        display: flex;
        flex-direction: column;
    }
    @media (min-width: 992px) {
        .evaluation-viewport-shell {
            height: 100vh;
            height: 100dvh;
            min-height: 0;
        }
    }
</style>

@endsection