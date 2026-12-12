<form method="POST" action="{{ route('login.authenticate') }}"
    class="space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf

    <div>
        <label for="email" class="block text-sm font-medium text-stone-700">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
            autocomplete="username"
            class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
        @error('email')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
            class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
        @error('password')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit"
        class="w-full rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300">
        Masuk
    </button>
</form>