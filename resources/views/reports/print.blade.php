@extends('layouts.print')

@section('title', $report['title'])
@section('doc-title', strtoupper($report['title']))

@section('body')
    <table>
        <thead>
            <tr>
                @foreach ($report['headers'] as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['headers']) }}">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
