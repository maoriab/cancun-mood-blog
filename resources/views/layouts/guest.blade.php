<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Entrar · Cancún Mood Blog</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Display:wght@900&family=Noto+Sans:wght@400;600;700&display=swap" rel="stylesheet">
        <script src="https://cdn.tailwindcss.com"></script>
        <style>body{font-family:"Noto Sans",Arial,sans-serif}</style>
    </head>
    <body class="text-[#0E0E0E] antialiased bg-[#F5F2EA]">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
            <a href="{{ route('vista.home') }}" class="text-center">
                <span class="block text-4xl leading-none tracking-tight" style="font-family:'Noto Sans Display','Arial Black',sans-serif;font-weight:900">CANCÚN MOOD</span>
                <span class="inline-block mt-2 bg-[#DAFD45] text-xs font-bold uppercase tracking-widest px-2 py-0.5">Blog / Panel</span>
            </a>

            <div class="w-full sm:max-w-md mt-8 px-6 py-6 bg-white border-2 border-[#0E0E0E]">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
