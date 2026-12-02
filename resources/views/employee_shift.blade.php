@extends('layouts.newapp')

@section('head')
<title>Employee Shift</title>
@endsection

@section('content')

<page-header title="Employee Shift Manager"></page-header>

<div class="container-fluid px-3 px-md-4 py-3 m-0">

    <employee-shift-manager :shifts="{{ $shifts }}" :locations="{{ $locations }}" :departments="{{ $departments }}"></employee-shift-manager>

</div>

@endsection