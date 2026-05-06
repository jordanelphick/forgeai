<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fluxora - Engineered Digital Flow</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            content: ["./resources/**/*.blade.php"],
            theme: {
                extend: {
                    colors: {
                        flux: {
                            blue: '#0066FF',
                            teal: '#00D4CC',
                            graphite: '#1A1A1A',
                            glow: '#00FFCC',
                            warm: '#F5F5F5',
                            success: '#00CC88',
                        },
                    },
                    fontFamily: {
                        heading: ['Sora', 'Inter', 'system-ui', 'sans-serif'],
                        body: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    backgroundImage: {
                        'flux-gradient': 'linear-gradient(120deg, #0066FF 0%, #00D4CC 100%)',
                    },
                }
            }
        }
    </script>

    <!-- Livewire Styles -->
    @livewireStyles

    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #0B0D12;
            color: #FFFFFF;
        }
        .flux-brand-mark {
            background: linear-gradient(120deg, #0066FF 0%, #00D4CC 72%, #00FFCC 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
    </style>
</head>
<body class="bg-[#0B0D12] text-white font-body">

@yield('content')

<footer class="border-t border-white/10">
    <div class="max-w-6xl mx-auto px-6 py-6 flex flex-wrap items-center gap-4 text-sm text-zinc-400">
        <a class="hover:text-white" href="{{ route('legal.privacy') }}">Privacy</a>
        <a class="hover:text-white" href="{{ route('legal.terms') }}">Terms</a>
        <a class="hover:text-white" href="{{ route('legal.cookie-policy') }}">Cookies</a>
        <a class="hover:text-white" href="{{ route('legal.refund-policy') }}">Refunds</a>
        <a class="hover:text-white" href="{{ route('contact') }}">Support</a>
    </div>
</footer>

<!-- Livewire Scripts -->
@livewireScripts

</body>
</html>
