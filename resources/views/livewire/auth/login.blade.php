<section class="mx-auto max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="judul-login">
    <h1 id="judul-login" class="text-2xl font-bold text-slate-950">Masuk ke sistem</h1>
    <p class="mt-2 text-slate-700">Gunakan akun yang diberikan oleh administrator klinik.</p>

    <form wire:submit="login" class="mt-6 space-y-5">
        <div>
            <label for="email" class="mb-1 block font-medium text-slate-900">Alamat surel</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" required autofocus aria-invalid="@error('email') true @else false @enderror" class="min-h-11 w-full rounded-md border border-slate-500 px-3 text-slate-950 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('email')<p role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block font-medium text-slate-900">Kata sandi</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password" required aria-invalid="@error('password') true @else false @enderror" class="min-h-11 w-full rounded-md border border-slate-500 px-3 text-slate-950 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('password')<p role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="min-h-11 w-full rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Masuk</button>
    </form>
</section>
