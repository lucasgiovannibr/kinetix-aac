@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="frame mb-4">
        <div class="frame-head">{{ $title }}</div>
    </section>
    <div class="parchment p-8 text-center">
        <h2 class="font-display text-xl font-bold text-parch-700">Em breve</h2>
        <p class="mt-2 text-sm">Esta página ainda está em desenvolvimento.</p>
    </div>
@endsection
