@extends(auth()->check() ? 'layouts.app' : 'errors::minimal')
@section('title', 'Trop de tentatives')
@section('code', '429')
@section('message', 'Trop de tentatives. Patientez avant de réessayer.')

@section('content')
<x-page-header :titre="'Trop de tentatives'" icone="bi-hourglass-split" />
<p>Patientez avant de réessayer.</p>
@endsection
