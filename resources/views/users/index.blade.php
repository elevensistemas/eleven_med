@extends('layouts.admin')

@section('title', 'Gestión de Usuarios')
@section('subtitle', 'Visualiza y administra el equipo y perfiles clínicos')

@section('content')
@php
    $isAdmin = auth()->check() && auth()->user()->hasRole('administrador');
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 mb-md-4">
    <form method="GET" action="{{ route('users.index') }}" class="search-box flex-grow-1" style="max-width: 420px; min-width: min(100%, 240px);">
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3" id="searchIcon">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control border-start-0 rounded-end-pill py-2 shadow-sm" placeholder="Buscar por correo o nombre..." aria-label="Search">
        </div>
    </form>
    <div class="flex-grow-1 flex-sm-grow-0">
        <a href="{{ route('users.create') }}" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm fw-medium d-flex align-items-center justify-content-center gap-2 w-100" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); border:none;">
            <i class="bi bi-person-plus-fill"></i> Nuevo Usuario
        </a>
    </div>
</div>

<div class="modern-card p-0">
    <!-- VISTA TARJETAS PARA CELULARES (< 768px) -->
    <div class="d-md-none">
        @forelse($users as $user)
            @php $userActive = (bool)($user->is_active ?? true); @endphp
            <div class="p-3 border-bottom" style="{{ !$userActive ? 'opacity: 0.72;' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center min-w-0">
                        <img src="{{ $user->avatar_url }}" width="42" height="42" class="shadow-sm rounded-circle object-fit-cover flex-shrink-0">
                        <div class="ms-2.5 min-w-0 ps-2">
                            <span class="d-block fw-bold text-dark text-truncate">{{ $user->name }}</span>
                            <small class="text-muted d-block text-truncate">{{ $user->email }}</small>
                        </div>
                    </div>
                    @if($userActive)
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill fw-medium flex-shrink-0" style="font-size: 0.72rem;">Activo</span>
                    @else
                        <span class="badge border border-warning px-2.5 py-1 rounded-pill fw-bold flex-shrink-0" style="background-color: #fef3c7; color: #92400e; font-size: 0.72rem;">Inactivo</span>
                    @endif
                </div>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-1">
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($user->roles as $role)
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill fw-medium text-capitalize" style="font-size: 0.72rem;">
                                {{ $role->name }}
                            </span>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center gap-1.5">
                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.75rem;">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        @if($isAdmin && auth()->id() !== $user->id)
                            <form action="{{ route('users.toggleActive', $user) }}" method="POST" class="d-inline m-0">
                                @csrf
                                @if($userActive)
                                    <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.75rem;" onclick="return confirm('¿Inactivar temporalmente a {{ $user->name }} conservando su contraseña?');">
                                        <i class="bi bi-pause-circle"></i> Inactivar
                                    </button>
                                @else
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.75rem;">
                                        <i class="bi bi-play-circle-fill"></i> Rehabilitar
                                    </button>
                                @endif
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5 text-muted">No hay usuarios registrados</div>
        @endforelse
    </div>

    <!-- VISTA TABLA PARA TABLETS Y ESCRITORIO (>= 768px) -->
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th scope="col" class="py-3 ps-4 text-muted text-uppercase fw-semibold" style="font-size: 0.8rem;">Usuario / Cargo</th>
                    <th scope="col" class="py-3 text-muted text-uppercase fw-semibold" style="font-size: 0.8rem;">Contacto</th>
                    <th scope="col" class="py-3 text-muted text-uppercase fw-semibold" style="font-size: 0.8rem;">Rol de Sistema</th>
                    <th scope="col" class="py-3 text-muted text-uppercase fw-semibold" style="font-size: 0.8rem;">Estado</th>
                    <th scope="col" class="py-3 text-end pe-4 text-muted text-uppercase fw-semibold" style="font-size: 0.8rem;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                @php
                    $userActive = (bool)($user->is_active ?? true);
                @endphp
                <tr style="{{ !$userActive ? 'opacity: 0.68;' : '' }}">
                    <td class="ps-4 py-3">
                        <div class="d-flex align-items-center">
                            <img src="{{ $user->avatar_url }}" width="45" height="45" class="shadow-sm rounded-circle object-fit-cover">
                            <div class="ms-3">
                                <span class="d-block fw-bold text-dark">{{ $user->name }}</span>
                                <small class="text-muted">ID: CRT-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</small>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <span class="d-block text-dark"><i class="bi bi-envelope me-1 text-muted"></i> {{ $user->email }}</span>
                    </td>
                    <td class="py-3">
                        @foreach($user->roles as $role)
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill fw-medium text-capitalize">
                                {{ $role->name }}
                            </span>
                        @endforeach
                    </td>
                    <td class="py-3">
                        @if($userActive)
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill fw-medium">
                                <i class="bi bi-circle-fill me-1" style="font-size:0.5rem;"></i> Activo
                            </span>
                        @else
                            <span class="badge bg-warning bg-opacity-15 text-warning-emphasis border border-warning border-opacity-50 px-3 py-2 rounded-pill fw-bold" style="background-color: #fef3c7; color: #92400e;">
                                <i class="bi bi-pause-circle-fill me-1"></i> Inactivo (Temporal)
                            </span>
                        @endif
                    </td>
                    <td class="text-end pe-4 py-3">
                        <div class="d-inline-flex align-items-center gap-1">
                            @if($isAdmin && auth()->id() !== $user->id)
                                <form action="{{ route('users.toggleActive', $user) }}" method="POST" class="d-inline m-0">
                                    @csrf
                                    @if($userActive)
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.76rem;" title="Inactivar temporalmente conservando su contraseña" onclick="return confirm('¿Inactivar temporalmente a {{ $user->name }}? No podrá entrar al sistema hasta que lo rehabilites, pero conservará su misma contraseña.');">
                                            <i class="bi bi-pause-circle me-1"></i>Inactivar
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.76rem;" title="Rehabilitar usuario con su misma contraseña">
                                            <i class="bi bi-play-circle-fill me-1"></i>Rehabilitar
                                        </button>
                                    @endif
                                </form>
                            @endif

                            <div class="dropdown">
                                <button class="btn btn-light btn-sm rounded-circle p-2 shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                    <li><a class="dropdown-item py-2" href="{{ route('users.edit', $user) }}"><i class="bi bi-pencil me-2 text-warning"></i> Editar Perfil / Roles</a></li>
                                    @if($isAdmin)
                                        @if(auth()->id() !== $user->id)
                                        <li>
                                            <form action="{{ route('users.toggleActive', $user) }}" method="POST">
                                                @csrf
                                                @if($userActive)
                                                    <button class="dropdown-item py-2 text-warning-emphasis fw-semibold" type="submit" onclick="return confirm('¿Inactivar temporalmente a {{ $user->name }}? Su contraseña se conservará intacta.');">
                                                        <i class="bi bi-pause-circle-fill me-2 text-warning"></i> Inactivar temporalmente
                                                    </button>
                                                @else
                                                    <button class="dropdown-item py-2 text-success fw-bold" type="submit">
                                                        <i class="bi bi-play-circle-fill me-2 text-success"></i> Rehabilitar (misma clave)
                                                    </button>
                                                @endif
                                            </form>
                                        </li>
                                        @endif
                                        <li>
                                            <form action="{{ route('users.resetPassword', $user) }}" method="POST">
                                                @csrf
                                                <button class="dropdown-item py-2" type="submit" onclick="return confirm('¿Restablecer la contraseña a elevenmed2026 para {{ $user->name }}?');">
                                                    <i class="bi bi-key me-2 text-info"></i> Resetear Clave
                                                </button>
                                            </form>
                                        </li>
                                        @if(auth()->id() !== $user->id)
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('users.destroy', $user) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button class="dropdown-item py-2 text-danger" type="submit" onclick="return confirm('⚠️ ATENCIÓN: Esto ELIMINARÁ definitivamente al usuario {{ $user->name }}. Si solo querés pausar su acceso conservando su contraseña, usá el botón Inactivar. ¿Eliminar definitivamente?');">
                                                    <i class="bi bi-trash3 me-2"></i> Eliminar definitivamente
                                                </button>
                                            </form>
                                        </li>
                                        @endif
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                        No hay usuarios registrados
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <!-- Pagination -->
    <div class="px-4 py-3 border-top">
        {{ $users->links() }}
    </div>
</div>
@endsection
