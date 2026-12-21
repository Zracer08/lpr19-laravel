@extends('layouts.app')
@section('title', 'Аэропорты')
@section('content')
<h1>Аэропорты</h1>
<div class="box">
<table>
    <thead><tr><th>Код</th><th>Город</th><th>Рейсов</th><th>Действия</th></tr></thead>
    <tbody>
    @forelse($airports as $airport)
        <tr>
            <td>{{ $airport->code }}</td>
            <td>{{ $airport->city }}</td>
            <td><a href="{{ route('flights.index', ['airport_id' => $airport->id]) }}">{{ $airport->flights_count }}</a></td>
            <td>
                <form method="post" action="{{ route('airports.destroy', $airport) }}" onsubmit="return confirm('Удалить аэропорт?')">
                    @csrf
                    @method('DELETE')
                    <button class="danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4">Нет аэропортов</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
