@extends('app')

@section('title', 'phpVMS Addon Kit examples')

@section('content')
    <main>
        <h1>phpVMS Addon Kit examples</h1>
        <p>This page exercises add-on routes, views, models, policies, and events.</p>

        <form method="POST" action="{{ route('addon-kit.examples.store') }}">
            @csrf
            <label for="addon-kit-title">Example title</label>
            <input id="addon-kit-title" name="title" maxlength="100" required>
            <button type="submit">Create example record</button>
        </form>

        @error('title')
            <p role="alert">{{ $message }}</p>
        @enderror

        <ul>
            @forelse ($records as $record)
                <li>
                    {{ $record->title }}
                    <form method="POST" action="{{ route('addon-kit.examples.destroy', $record) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Delete</button>
                    </form>
                </li>
            @empty
                <li>No example records yet.</li>
            @endforelse
        </ul>
    </main>
@endsection
