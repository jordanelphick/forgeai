@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-16">
        <div class="max-w-md mx-auto px-6">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-5">
                <h1 class="text-2xl font-bold text-white">Reset Password</h1>
                <p class="text-sm text-zinc-400">Enter your account email to receive a password reset link.</p>

                @if (session('status'))
                    <div class="rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf
                    <input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@fluxora.au" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                    <button type="submit" class="w-full inline-flex items-center justify-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-3 rounded-xl">
                        Send Reset Link
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
