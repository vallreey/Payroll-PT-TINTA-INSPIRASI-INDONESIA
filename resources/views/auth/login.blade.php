<x-guest-layout title="Login">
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
            <section aria-labelledby="login-heading" class="flex flex-col gap-5 rounded-lg border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-1 text-center">
                    <h1 id="login-heading" class="font-display text-2xl font-bold text-[#1A1B23]">Login</h1>
                    <p class="text-sm text-[#64748B]">Selamat Datang Kembali</p>
                </div>

                @if (session('status'))
                    <div role="status" class="rounded-md border border-[#DCFCE7] bg-[#DCFCE7] px-3.5 py-2.5 text-xs font-medium text-[#15803D]">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4" aria-labelledby="login-heading">
                    @csrf

                    {{-- Email --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-[13px] font-medium text-[#434655]">Email</label>
                        <div class="flex min-h-12 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 transition-colors focus-within:border-[#1D4ED8] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#EFF6FF]">
                            <x-icon name="mail" size="size-[18px]" class="text-[#64748B]" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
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
                                   autocomplete="current-password" enterkeyhint="done"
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

                    @error('auth')
                        <p role="alert" class="rounded-md border border-[#FFDAD6] bg-[#FFDAD6] px-3 py-2 text-xs font-medium text-[#93000A]">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                            class="inline-flex min-h-12 w-full items-center justify-center rounded bg-[#1D4ED8] px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0037B0] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                        Login
                    </button>
                </form>

                <p class="text-center text-xs text-[#64748B]">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="ml-1 text-[13px] font-medium text-[#1D4ED8] hover:underline">Register</a>
                </p>
            </section>
        </main>

        {{-- Subtle Footer --}}
        <footer class="pb-1 text-center">
            <p class="text-xs text-[#434655]">&copy; 2026 PT. Tinta Inspirasi Indonesia &nbsp;&bull;&nbsp; v1.0</p>
        </footer>

    </div>
</x-guest-layout>
