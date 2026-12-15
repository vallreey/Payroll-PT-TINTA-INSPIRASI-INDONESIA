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
