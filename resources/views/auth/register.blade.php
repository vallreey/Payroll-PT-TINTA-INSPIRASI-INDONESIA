<x-guest-layout title="Register">
    <div class="auth-page">
        <main class="auth-shell auth-shell--register" aria-label="Halaman registrasi">
            <section class="auth-form-panel" aria-labelledby="register-heading">
                <header class="auth-brand">
                    <span class="auth-brand__mark">
                        <img src="{{ asset('images/logoPT.png') }}" alt="">
                    </span>
                    <span>PT. Tinta Inspirasi Indonesia</span>
                </header>

                <div class="auth-content">
                    <div class="auth-heading">
                        <h1 id="register-heading">Register</h1>
                        <p>Selamat Datang di Perusahaan</p>
                    </div>

                <form method="POST" action="{{ route('register') }}" class="auth-form" aria-labelledby="register-heading">
                    @csrf

                    {{-- Nama Lengkap --}}
                    <div class="auth-field">
                        <label for="name">Nama Lengkap</label>
                        <div class="auth-input">
                            <x-icon name="user" size="size-[18px]" />
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                                   autocomplete="name" autocorrect="off" spellcheck="false" enterkeyhint="next"
                                   placeholder="Nama Lengkap"
                                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        </div>
                        @error('name')
                            <p id="name-error" class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- NIK --}}
                    <div class="auth-field">
                        <label for="nik">NIK</label>
                        <div class="auth-input">
                            <x-icon name="badge" size="size-[18px]" />
                            <input id="nik" type="text" name="nik" value="{{ old('nik') }}" required
                                   inputmode="numeric" autocomplete="off" enterkeyhint="next"
                                   placeholder="NIK"
                                   @error('nik') aria-invalid="true" aria-describedby="nik-error" @enderror>
                        </div>
                        @error('nik')
                            <p id="nik-error" class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="auth-field">
                        <label for="email">Email</label>
                        <div class="auth-input">
                            <x-icon name="mail" size="size-[18px]" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                   autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next"
                                   placeholder="nama@perusahaan.co.id"
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        </div>
                        @error('email')
                            <p id="email-error" class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="auth-field" x-data="{ show: false }">
                        <label for="password">Password</label>
                        <div class="auth-input">
                            <x-icon name="lock" size="size-[18px]" />
                            <input id="password" :type="show ? 'text' : 'password'" name="password" required
                                   autocomplete="new-password" enterkeyhint="done"
                                   placeholder="Masukkan password"
                                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" @click="show = !show"
                                    :aria-pressed="show.toString()"
                                    :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                                    class="auth-eye">
                                <span x-show="!show"><x-icon name="eye-off" size="size-[18px]" /></span>
                                <span x-cloak x-show="show"><x-icon name="eye" size="size-[18px]" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="auth-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ingat saya + Lupa password --}}
                    <div class="auth-register-options">
                        <label for="remember">
                            <input id="remember" type="checkbox" name="remember"
                                   class="auth-checkbox">
                            <span>Ingat Saya</span>
                        </label>
                        <a href="{{ route('password.request') }}">Lupa Password?</a>
                    </div>

                    {{-- Submit --}}
                    <button type="submit" class="auth-submit">Register</button>
                </form>

                    <p class="auth-switch">Sudah memiliki akun? <a href="{{ route('login') }}">Login</a></p>

                    <div class="auth-divider"><span>atau</span></div>

                    <a href="{{ route('auth.google') }}" class="auth-social">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"></path>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"></path>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"></path>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"></path>
                    </svg>
                        <span>Register dengan Google</span>
                    </a>
                </div>

                <footer class="auth-footer">&copy; 2026 PT. Tinta Inspirasi Indonesia &nbsp; &bull; &nbsp; v1.0</footer>
            </section>

            <aside class="auth-image-panel" aria-label="Gedung PT. Tinta Inspirasi Indonesia">
                <img src="{{ asset('images/buildings.png') }}" alt="Gedung PT. Tinta Inspirasi Indonesia">
                <div class="auth-mobile-brand">
                    <span class="auth-brand__mark">
                        <img src="{{ asset('images/logoPT.png') }}" alt="">
                    </span>
                    <span>PT. Tinta Inspirasi Indonesia</span>
                </div>
            </aside>
        </main>

    </div>
</x-guest-layout>
