<x-guest-layout title="Register">
    <div class="flex min-h-dvh flex-col justify-between bg-[#F4F7FE] px-4 py-6 sm:px-6">

        {{-- Top Brand Header --}}
        <header class="flex flex-col items-center gap-2 pt-2 sm:pt-4">
            <div class="flex size-12 items-center justify-center rounded-full border border-[#E2E8F0] bg-white p-2 shadow-sm">
                <img src="{{ asset('images/logoPT.png') }}" alt="PT. Tinta Inspirasi Indonesia" class="size-8 object-contain">
            </div>
            <span class="font-display text-center text-sm font-semibold text-[#1A1B23]">PT. Tinta Inspirasi Indonesia</span>
        </header>

        {{-- Main Auth Card --}}
        <main class="mx-auto my-auto w-full max-w-sm py-4">
            <section aria-labelledby="register-heading" class="flex flex-col gap-5 rounded-lg border border-[#E2E8F0] bg-white p-6 shadow-sm">

                <div class="flex flex-col gap-1 text-center">
                    <h1 id="register-heading" class="font-display text-2xl font-bold text-[#1A1B23]">Register</h1>
                    <p class="text-sm text-[#64748B]">Selamat Datang di Perusahaan</p>
                </div>

                <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4" aria-labelledby="register-heading">
                    @csrf

                    {{-- Nama Lengkap --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="name" class="text-[13px] font-medium text-[#434655]">Nama Lengkap</label>
                        <div class="flex min-h-12 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 transition-colors focus-within:border-[#1D4ED8] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#EFF6FF]">
                            <x-icon name="user" size="size-[18px]" class="text-[#64748B]" />
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                                   autocomplete="name" autocorrect="off" spellcheck="false" enterkeyhint="next"
                                   placeholder="Nama Lengkap"
                                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                   class="w-full border-0 bg-transparent p-0 text-base text-[#1A1B23] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-sm">
                        </div>
                        @error('name')
                            <p id="name-error" class="text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- NIK --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="nik" class="text-[13px] font-medium text-[#434655]">NIK</label>
                        <div class="flex min-h-12 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 transition-colors focus-within:border-[#1D4ED8] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#EFF6FF]">
                            <x-icon name="badge" size="size-[18px]" class="text-[#64748B]" />
                            <input id="nik" type="text" name="nik" value="{{ old('nik') }}" required
                                   inputmode="numeric" autocomplete="off" enterkeyhint="next"
                                   placeholder="NIK"
                                   @error('nik') aria-invalid="true" aria-describedby="nik-error" @enderror
                                   class="w-full border-0 bg-transparent p-0 text-base tabular-nums text-[#1A1B23] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-sm">
                        </div>
                        @error('nik')
                            <p id="nik-error" class="text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-[13px] font-medium text-[#434655]">Email</label>
                        <div class="flex min-h-12 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 transition-colors focus-within:border-[#1D4ED8] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#EFF6FF]">
                            <x-icon name="mail" size="size-[18px]" class="text-[#64748B]" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                   autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next"
                                   placeholder="nama@perusahaan.co.id"
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                   class="w-full border-0 bg-transparent p-0 text-base text-[#1A1B23] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-sm">
                        </div>
                        @error('email')
                            <p id="email-error" class="text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="flex flex-col gap-1.5" x-data="{ show: false }">
                        <label for="password" class="text-[13px] font-medium text-[#434655]">Password</label>
                        <div class="flex min-h-12 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 transition-colors focus-within:border-[#1D4ED8] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#EFF6FF]">
                            <x-icon name="lock" size="size-[18px]" class="text-[#64748B]" />
                            <input id="password" :type="show ? 'text' : 'password'" name="password" required
                                   autocomplete="new-password" enterkeyhint="done"
                                   placeholder="Masukkan password"
                                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                   class="w-full border-0 bg-transparent p-0 text-base text-[#1A1B23] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-sm">
                            <button type="button" @click="show = !show"
                                    :aria-pressed="show.toString()"
                                    :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                                    class="inline-flex size-8 shrink-0 items-center justify-center rounded text-[#64748B] hover:text-[#1A1B23] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                <span x-show="!show"><x-icon name="eye-off" size="size-[18px]" /></span>
                                <span x-cloak x-show="show"><x-icon name="eye" size="size-[18px]" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ingat saya + Lupa password --}}
                    <div class="flex items-center justify-between gap-2 py-0.5">
                        <label for="remember" class="inline-flex cursor-pointer select-none items-center gap-2">
                            <input id="remember" type="checkbox" name="remember"
                                   class="size-4 rounded border-[#E2E8F0] text-[#1D4ED8] focus:ring-[#1D4ED8]">
                            <span class="text-xs text-[#64748B]">Ingat Saya</span>
                        </label>
                        <a href="{{ route('password.request') }}"
                           class="text-[13px] font-medium text-[#1D4ED8] hover:underline">Lupa Password?</a>
                    </div>

                    {{-- Submit --}}
                    <button type="submit"
                            class="inline-flex min-h-12 w-full items-center justify-center rounded bg-[#1D4ED8] px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0037B0] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                        Register
                    </button>
                </form>

                {{-- Sudah punya akun --}}
                <p class="text-center text-xs text-[#64748B]">
                    Sudah Memiliki akun?
                    <a href="{{ route('login') }}" class="ml-1 text-[13px] font-medium text-[#1D4ED8] hover:underline">Login</a>
                </p>

                {{-- Divider --}}
                <div class="flex items-center gap-3">
                    <div class="h-px flex-1 bg-[#E2E8F0]"></div>
                    <span class="text-xs text-[#64748B]">atau</span>
                    <div class="h-px flex-1 bg-[#E2E8F0]"></div>
                </div>

                {{-- Google Register --}}
                <a href="{{ route('auth.google') }}"
                   class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded border border-[#E2E8F0] bg-white px-4 py-3 text-sm font-medium text-[#1A1B23] transition-colors hover:bg-[#F8FAFC] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                    Register dengan Google
                    <svg viewBox="0 0 24 24" class="size-5 shrink-0" aria-hidden="true">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"></path>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"></path>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"></path>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"></path>
                    </svg>
                </a>

            </section>
        </main>

        {{-- Subtle Footer --}}
        <footer class="pb-1 text-center">
            <p class="text-xs text-[#434655]">&copy; 2026 PT. Tinta Inspirasi Indonesia &nbsp;&bull;&nbsp; v1.0</p>
        </footer>

    </div>
</x-guest-layout>
