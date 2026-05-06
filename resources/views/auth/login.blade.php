@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-16">
        <div class="max-w-md mx-auto px-6">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-5">
                <div>
                    <h1 class="text-2xl font-bold text-white">Admin Login</h1>
                    <p class="text-sm text-zinc-400 mt-2">
                        Sign in with your admin account to access operational tools.
                    </p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs uppercase tracking-wide text-zinc-500 mb-2">
                            Email
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            value="{{ old('email') }}"
                            autocomplete="email"
                            class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400"
                            placeholder="you@fluxora.au"
                        />
                    </div>
                    <div>
                        <label for="password" class="block text-xs uppercase tracking-wide text-zinc-500 mb-2">
                            Password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400"
                            placeholder="Enter your password"
                        />
                    </div>

                    @if ($errors->any())
                        <div class="rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-3 rounded-xl"
                    >
                        Sign In
                    </button>
                </form>

                <a href="{{ route('password.request') }}" class="inline-flex text-sm text-cyan-300 hover:text-cyan-200">
                    Forgot your password?
                </a>
            </div>
        </div>
    </div>
@endsection
