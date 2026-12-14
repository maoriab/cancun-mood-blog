@extends('layouts.admin')

@section('title', 'Usuarios')

@section('content')
<div class="mb-8">
    <p class="text-xs font-bold uppercase tracking-widest text-muted">Quién puede entrar al panel</p>
    <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">Usuarios.</h1>
</div>

<div class="grid gap-6 lg:grid-cols-[1fr_320px] items-start">
    <div class="bg-white border-2 border-ink divide-y divide-ink/10">
        @foreach ($users as $user)
            @php($isMe = $user->is(auth()->user()))
            <details class="group">
                <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer list-none">
                    <div class="min-w-0">
                        <span class="font-semibold">{{ $user->name }}</span>
                        @if ($isMe)<span class="ml-1 bg-lime text-[11px] font-bold uppercase tracking-widest px-1.5 py-0.5">Tú</span>@endif
                        @if ($user->is_admin)<span class="ml-1 bg-ink text-paper text-[11px] font-bold uppercase tracking-widest px-1.5 py-0.5">Admin</span>@endif
                        <span class="block sm:inline sm:ml-2 text-xs text-muted truncate">{{ $user->email }}</span>
                    </div>
                    <span class="text-sm whitespace-nowrap"><span class="text-mood group-open:hidden">Editar</span><span class="text-mood hidden group-open:inline">Cerrar</span></span>
                </summary>
                <div class="px-5 pb-5 flex flex-wrap items-end gap-3">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="grid sm:grid-cols-2 gap-3 flex-1">
                        @csrf @method('PUT')
                        <label class="text-xs font-bold uppercase">Nombre
                            <input name="name" value="{{ $user->name }}" required class="block w-full mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <label class="text-xs font-bold uppercase">Correo
                            <input name="email" type="email" value="{{ $user->email }}" required class="block w-full mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <label class="text-xs font-bold uppercase">Nueva contraseña <span class="normal-case font-normal text-muted">(déjala vacía para no cambiarla)</span>
                            <input name="password" type="password" autocomplete="new-password" minlength="8" class="block w-full mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <label class="text-xs font-bold uppercase">Confirmar Contraseña
                            <input name="password_confirmation" type="password" autocomplete="new-password" class="block w-full mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <label class="sm:col-span-2 flex items-center gap-2 text-sm">
                            @if ($isMe)
                                {{-- No te puedes quitar el permiso a ti mismo --}}
                                <input type="hidden" name="is_admin" value="1">
                                <input type="checkbox" checked disabled class="w-4 h-4"> <span class="text-muted">Administrador (no puedes quitártelo a ti mismo)</span>
                            @else
                                <input type="checkbox" name="is_admin" value="1" @checked($user->is_admin) class="w-4 h-4 accent-[#032AEA]">
                                <span><b>Administrador</b> <span class="text-muted">— puede ver y cambiar los usuarios</span></span>
                            @endif
                        </label>
                        <div><button class="bg-ink text-paper px-4 py-2 font-semibold">Guardar</button></div>
                    </form>
                    @unless ($isMe)
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                              onsubmit="return confirm('¿Eliminar a {{ $user->name }}? Ya no podrá entrar al panel. Sus artículos se quedan.')">
                            @csrf @method('DELETE')
                            <button class="text-red-700 px-2 py-2">Eliminar</button>
                        </form>
                    @endunless
                </div>
            </details>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="bg-white border-2 border-ink p-6 space-y-4">
        @csrf
        <h2 class="font-display font-black text-xl">Nuevo usuario</h2>
        <label class="block text-xs font-bold uppercase tracking-widest">Nombre
            <input name="name" value="{{ old('name') }}" required maxlength="255" class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal" placeholder="Ej. Ana López">
        </label>
        <label class="block text-xs font-bold uppercase tracking-widest">Correo
            <input name="email" type="email" value="{{ old('email') }}" required class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal" placeholder="ana@cancunmood.com">
        </label>
        <label class="block text-xs font-bold uppercase tracking-widest">Contraseña <span class="normal-case font-normal text-muted">(mínimo 8)</span>
            <input name="password" type="password" required minlength="8" autocomplete="new-password" class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal">
        </label>
        <label class="block text-xs font-bold uppercase tracking-widest">Confirmar Contraseña
            <input name="password_confirmation" type="password" required autocomplete="new-password" class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal">
        </label>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin')) class="w-4 h-4 mt-0.5 accent-[#032AEA]">
            <span><b>Administrador</b><br><span class="text-muted">Puede ver y cambiar los usuarios. Si no lo marcas, solo podrá escribir y editar artículos.</span></span>
        </label>
        <button class="w-full bg-mood text-paper py-2.5 font-bold uppercase tracking-wide hover:bg-ink">Crear usuario</button>
        <p class="text-xs text-muted">Pásale su correo y contraseña por un medio seguro. Puede cambiarla después desde aquí.</p>
    </form>
</div>
@endsection
