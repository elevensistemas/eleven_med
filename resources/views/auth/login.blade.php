@extends('layouts.app')

@section('content')
<style>
    .cv-login-scene {
        position: relative;
        min-height: 100vh;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        overflow: hidden;
        font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
        background: radial-gradient(circle at 50% 0%, #151e38 0%, #0a0f1f 58%, #060913 100%);
    }

    .cv-login-bg {
        position: absolute;
        inset: 0;
        background-image: url('{{ asset('images/login-bg.png') }}');
        background-size: cover;
        background-position: center;
        filter: blur(14px) brightness(0.32) saturate(1.15);
        transform: scale(1.06);
        z-index: 0;
        pointer-events: none;
    }

    /* Luces ambientales suaves de fondo (muy sutiles y cuidadas) */
    .cv-ambient-orb-1,
    .cv-ambient-orb-2 {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        z-index: 0;
        filter: blur(70px);
    }
    .cv-ambient-orb-1 {
        width: 420px;
        height: 420px;
        top: -90px;
        left: calc(50% - 310px);
        background: radial-gradient(circle, rgba(56, 189, 248, 0.16) 0%, transparent 70%);
        animation: cvAmbientFloat 9s ease-in-out infinite alternate;
    }
    .cv-ambient-orb-2 {
        width: 440px;
        height: 440px;
        bottom: -110px;
        right: calc(50% - 320px);
        background: radial-gradient(circle, rgba(124, 58, 237, 0.18) 0%, transparent 70%);
        animation: cvAmbientFloat 11s ease-in-out infinite alternate-reverse;
    }

    @keyframes cvAmbientFloat {
        0% { transform: translate3d(0, 0, 0) scale(1); opacity: 0.78; }
        100% { transform: translate3d(14px, -12px, 0) scale(1.06); opacity: 1; }
    }

    /* Tarjeta Glass Ejecutiva */
    .cv-login-card {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 452px;
        padding: 2.75rem 2.6rem 2.25rem;
        border-radius: 26px;
        background: linear-gradient(165deg, rgba(19, 26, 48, 0.86) 0%, rgba(11, 16, 32, 0.92) 100%);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        border: 1px solid rgba(148, 163, 184, 0.16);
        box-shadow:
            0 30px 65px -15px rgba(0, 0, 0, 0.72),
            0 0 40px -10px rgba(94, 106, 210, 0.18),
            inset 0 1px 0 rgba(255, 255, 255, 0.12);
        animation: cvCardAppear 0.65s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* Hilo de luz superior (rim light) cuidado en el borde superior de la tarjeta */
    .cv-login-card::before {
        content: '';
        position: absolute;
        top: -1px;
        left: 14%;
        right: 14%;
        height: 1.5px;
        background: linear-gradient(90deg, transparent 0%, rgba(103, 232, 249, 0.65) 35%, rgba(196, 181, 253, 0.7) 65%, transparent 100%);
        border-radius: 2px;
        pointer-events: none;
    }

    @keyframes cvCardAppear {
        from { opacity: 0; transform: translateY(16px) scale(0.99); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* Escenario Luminoso del Logo Cortalezzi Visión */
    .cv-logo-stage {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.55rem 0.9rem;
        margin-bottom: 0.45rem;
    }

    /* Halo de luz ambiental detrás del isotipo y letras */
    .cv-logo-halo {
        position: absolute;
        inset: -10px -18px;
        background: radial-gradient(ellipse at 38% 50%, rgba(103, 232, 249, 0.24) 0%, rgba(139, 92, 246, 0.16) 46%, transparent 74%);
        filter: blur(18px);
        pointer-events: none;
        z-index: 0;
        animation: cvHaloBreathe 5.5s ease-in-out infinite;
    }

    @keyframes cvHaloBreathe {
        0%, 100% { opacity: 0.72; transform: scale(0.97); }
        50% { opacity: 1; transform: scale(1.04); }
    }

    .cv-logo-artwork-wrap {
        position: relative;
        z-index: 1;
        display: inline-block;
        line-height: 0;
    }

    .cv-logo-img {
        height: 82px;
        max-width: 288px;
        width: auto;
        object-fit: contain;
        filter:
            drop-shadow(0 2px 8px rgba(103, 232, 249, 0.28))
            drop-shadow(0 0 22px rgba(139, 92, 246, 0.22));
        transition: transform 0.35s ease, filter 0.35s ease;
    }

    /* Destello especular enmascarado: la luz viaja SOLO por encima de las piezas del ojo y letras del logo */
    .cv-logo-sheen {
        position: absolute;
        inset: 0;
        pointer-events: none;
        -webkit-mask-image: url('{{ asset('images/cortalezzi-logo-luminous.png') }}');
        -webkit-mask-size: contain;
        -webkit-mask-repeat: no-repeat;
        -webkit-mask-position: center;
        mask-image: url('{{ asset('images/cortalezzi-logo-luminous.png') }}');
        mask-size: contain;
        mask-repeat: no-repeat;
        mask-position: center;
        background: linear-gradient(
            112deg,
            transparent 0%,
            transparent 38%,
            rgba(255, 255, 255, 0.82) 49%,
            rgba(165, 243, 252, 0.65) 53%,
            transparent 64%,
            transparent 100%
        );
        background-size: 240% 100%;
        background-position: 160% 0;
        mix-blend-mode: screen;
        animation: cvLogoLightSweep 6.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }

    @keyframes cvLogoLightSweep {
        0%, 22% { background-position: 155% 0; }
        68%, 100% { background-position: -65% 0; }
    }

    .cv-logo-stage:hover .cv-logo-img {
        transform: translateY(-1px) scale(1.012);
        filter:
            drop-shadow(0 3px 12px rgba(103, 232, 249, 0.42))
            drop-shadow(0 0 28px rgba(139, 92, 246, 0.32));
    }

    .cv-subtitle-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 0.32rem 0.95rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.045);
        border: 1px solid rgba(148, 163, 184, 0.16);
        color: #cbd5e1;
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 1.9px;
        text-transform: uppercase;
    }
    .cv-subtitle-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #38bdf8;
        box-shadow: 0 0 8px #38bdf8;
    }

    /* Campos de formulario prolijos y legibles (incluyendo bloqueo del amarillo de autocompletado de Chrome) */
    .cv-field-label {
        display: block;
        color: #cbd5e1;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.3px;
        margin-bottom: 0.45rem;
    }

    .cv-input-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .cv-input-icon {
        position: absolute;
        left: 15px;
        color: #7dd3fc;
        font-size: 1.05rem;
        opacity: 0.88;
        pointer-events: none;
        z-index: 3;
        transition: color 0.2s ease, opacity 0.2s ease;
    }

    .cv-input {
        width: 100%;
        height: 50px;
        padding: 0.7rem 2.75rem 0.7rem 2.75rem;
        border-radius: 13px;
        background-color: #11182d !important;
        border: 1px solid rgba(148, 163, 184, 0.24) !important;
        color: #f8fafc !important;
        font-size: 0.96rem;
        font-weight: 500;
        outline: none;
        transition: border-color 0.22s ease, box-shadow 0.22s ease, background-color 0.22s ease;
    }

    .cv-input::placeholder {
        color: rgba(148, 163, 184, 0.55) !important;
        font-weight: 400;
    }

    .cv-input:focus {
        background-color: #141d36 !important;
        border-color: rgba(103, 232, 249, 0.6) !important;
        box-shadow:
            0 0 0 3.5px rgba(56, 189, 248, 0.14),
            0 0 18px rgba(99, 102, 241, 0.16) !important;
    }

    /* Neutralizar por completo el fondo amarillo claro del Autocompletar de Chrome/Safari/Edge */
    .cv-input:-webkit-autofill,
    .cv-input:-webkit-autofill:hover,
    .cv-input:-webkit-autofill:focus,
    .cv-input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 1000px #11182d inset !important;
        -webkit-text-fill-color: #f8fafc !important;
        caret-color: #7dd3fc !important;
        border: 1px solid rgba(125, 211, 252, 0.36) !important;
        transition: background-color 9999s ease-out 0s;
    }

    .cv-toggle-pwd {
        position: absolute;
        right: 12px;
        background: transparent;
        border: none;
        color: #94a3b8;
        padding: 4px 6px;
        border-radius: 8px;
        cursor: pointer;
        z-index: 3;
        transition: color 0.2s ease, background-color 0.2s ease;
    }
    .cv-toggle-pwd:hover {
        color: #e2e8f0;
        background: rgba(255, 255, 255, 0.06);
    }

    /* Checkbox & Link */
    .cv-remember-label {
        color: #cbd5e1;
        font-size: 0.86rem;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
    }
    .cv-checkbox {
        width: 1.08rem;
        height: 1.08rem;
        background-color: #11182d;
        border: 1.5px solid rgba(148, 163, 184, 0.4);
        border-radius: 5px;
        cursor: pointer;
    }
    .cv-checkbox:checked {
        background-color: #6366f1;
        border-color: #818cf8;
    }

    .cv-forgot-link {
        color: #a5b4fc;
        font-size: 0.85rem;
        font-weight: 500;
        text-decoration: none;
        transition: color 0.2s ease;
    }
    .cv-forgot-link:hover {
        color: #7dd3fc;
        text-decoration: underline;
    }

    /* Botón Principal con Luz Interna Sutil */
    .cv-submit-btn {
        position: relative;
        width: 100%;
        height: 52px;
        border: none;
        border-radius: 13px;
        background: linear-gradient(135deg, #4f46e5 0%, #6d28d9 52%, #7c3aed 100%);
        color: #ffffff;
        font-size: 0.98rem;
        font-weight: 700;
        letter-spacing: 0.3px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        box-shadow:
            0 10px 25px -6px rgba(99, 102, 241, 0.52),
            inset 0 1px 0 rgba(255, 255, 255, 0.26);
        transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
        overflow: hidden;
    }
    .cv-submit-btn:hover {
        transform: translateY(-1.5px);
        filter: brightness(1.07);
        box-shadow:
            0 14px 30px -6px rgba(109, 40, 217, 0.65),
            0 0 18px rgba(56, 189, 248, 0.22),
            inset 0 1px 0 rgba(255, 255, 255, 0.35);
        color: #ffffff;
    }
    .cv-submit-btn i {
        transition: transform 0.22s ease;
    }
    .cv-submit-btn:hover i {
        transform: translateX(3px);
    }

    .cv-footer {
        margin-top: 1.9rem;
        padding-top: 1.15rem;
        border-top: 1px solid rgba(148, 163, 184, 0.12);
        text-align: center;
        color: #94a3b8;
        font-size: 0.78rem;
        letter-spacing: 0.2px;
    }

    .cv-error-alert {
        background: rgba(239, 68, 68, 0.14);
        border: 1px solid rgba(248, 113, 113, 0.38);
        color: #fecaca;
        border-radius: 12px;
        padding: 0.7rem 0.95rem;
        font-size: 0.85rem;
        margin-bottom: 1.2rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    @media (max-width: 575.98px) {
        .cv-login-scene {
            min-height: 100dvh;
            padding: 0.9rem;
        }
        .cv-login-card {
            padding: 1.85rem 1.35rem 1.55rem;
            border-radius: 22px;
        }
        .cv-logo-img {
            height: 64px;
            max-width: min(230px, 68vw);
        }
        .cv-input {
            font-size: 16px !important;
        }
    }
</style>

<div class="cv-login-scene">
    <div class="cv-login-bg"></div>
    <div class="cv-ambient-orb-1"></div>
    <div class="cv-ambient-orb-2"></div>

    <div class="cv-login-card">
        <!-- Encabezado con Logo Iluminado y Brillo Especular Cuidado -->
        <div class="text-center mb-4">
            <div class="cv-logo-stage">
                <div class="cv-logo-halo"></div>
                <div class="cv-logo-artwork-wrap">
                    <img src="{{ asset('images/cortalezzi-logo-luminous.png') }}" alt="Cortalezzi Visión" class="cv-logo-img">
                    <div class="cv-logo-sheen"></div>
                </div>
            </div>
            <div class="mt-1">
                <span class="cv-subtitle-pill">
                    <span class="cv-subtitle-dot"></span>
                    Gestión Clínica &amp; Oftalmología
                </span>
            </div>
        </div>

        @if ($errors->any())
            <div class="cv-error-alert">
                <i class="bi bi-exclamation-circle-fill text-danger flex-shrink-0"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" autocomplete="on">
            @csrf

            <div class="mb-3">
                <label for="email" class="cv-field-label">Correo Electrónico</label>
                <div class="cv-input-group">
                    <i class="bi bi-envelope cv-input-icon"></i>
                    <input
                        id="email"
                        type="email"
                        class="cv-input @error('email') is-invalid @enderror"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        autofocus
                        placeholder="usuario@cortalezzi.com"
                    >
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="cv-field-label">Contraseña</label>
                <div class="cv-input-group">
                    <i class="bi bi-shield-lock cv-input-icon"></i>
                    <input
                        id="password"
                        type="password"
                        class="cv-input @error('password') is-invalid @enderror"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    >
                    <button type="button" class="cv-toggle-pwd" onclick="toggleLoginPwd()" title="Mostrar u ocultar contraseña" tabindex="-1">
                        <i class="bi bi-eye" id="togglePwdIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="form-check d-flex align-items-center gap-2 m-0 p-0">
                    <input class="form-check-input cv-checkbox m-0" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="cv-remember-label" for="remember">
                        Mantener sesión
                    </label>
                </div>
                @if (Route::has('password.request'))
                    <a class="cv-forgot-link" href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>

            <button type="submit" class="cv-submit-btn">
                <span>Ingresar al Sistema</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <div class="cv-footer">
            &copy; {{ date('Y') }} <strong>Cortalezzi Visión</strong> &middot; Historia Clínica Digital
        </div>
    </div>
</div>

<script>
    function toggleLoginPwd() {
        const input = document.getElementById('password');
        const icon = document.getElementById('togglePwdIcon');
        if (!input || !icon) return;
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    }
</script>
@endsection
