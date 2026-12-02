@extends('dashboard.layout')
@section('title', 'Sign in')

@section('content')
    <section class="narrow">
        <h1>Dashboard sign in</h1>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <label>Email <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
            <button>Sign in</button>
        </form>
        <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </section>
@endsection
