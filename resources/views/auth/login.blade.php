<x-guest-layout title="Login">
    <div class="auth-page">
        <main class="auth-shell" aria-label="Halaman login">
            <section class="auth-form-panel" aria-labelledby="login-heading">
                <header class="auth-brand">
                    <span class="auth-brand__mark">
                        <img src="{{ asset('images/logoPT.png') }}" alt="">
                    </span>
                    <span>PT. Tinta Inspirasi Indonesia</span>
                </header>

                <div class="auth-content">
                    <div class="auth-heading">
                        <h1 id="login-heading">Login</h1>
                        <p>Selamat Datang Kembali</p>
                    </div>

                    @if (session('status'))
                        <div role="status" class="auth-status">{{ session('status') }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="auth-form" aria-labelledby="login-heading">
                        @csrf

                        <div class="auth-field">
                            <label for="email">Email</label>
                            <div class="auth-input">
                                <x-icon name="mail" size="size-[18px]" />
                                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                                       autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false"
                                       placeholder="nama@perusahaan.co.id"
                                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            </div>
                            @error('email')
                                <p id="email-error" class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="auth-field" x-data="{ show: false }">
                            <label for="password">Password</label>
                            <div class="auth-input">
                                <x-icon name="lock" size="size-[18px]" />
                                <input id="password" :type="show ? 'text' : 'password'" name="password" required
                                       autocomplete="current-password" enterkeyhint="done" placeholder="Masukkan password"
                                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                                <button type="button" @click="show = !show" :aria-pressed="show.toString()"
                                        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" class="auth-eye">
                                    <span x-show="!show"><x-icon name="eye-off" size="size-[18px]" /></span>
                                    <span x-cloak x-show="show"><x-icon name="eye" size="size-[18px]" /></span>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        @error('auth')
                            <p role="alert" class="auth-error auth-error--alert">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="auth-submit">Login</button>
                    </form>

                    <p class="auth-switch">
                        Belum punya akun?
                        <a href="{{ route('register') }}">Register</a>
                    </p>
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
