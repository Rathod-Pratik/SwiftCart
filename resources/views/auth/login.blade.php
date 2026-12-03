
@extends('layouts.app')
@section('title', 'Login')
@section('content')
    <div class="min-h-[80vh] bg-[#e6f0f1] text-gray-900 flex justify-center">
        <div class="max-w-7xl m-0 sm:m-10 bg-white shadow sm:rounded-lg flex justify-center flex-1">
            <div data-aos="fade-right" class="flex-1 bg-[#b8d8da] text-center hidden lg:flex">
                <div class="m-12 xl:m-16 w-full bg-contain bg-center bg-no-repeat"
                    style="background-image: url('{{ asset('images/Login.webp') }}');">
                </div>
            </div>
            <div data-aos="fade-left" class="lg:w-1/2 xl:w-5/12 p-6 sm:p-12 flex justify-center items-center">
                <div class="mt-12 flex flex-col items-center">
                    <h1 class="text-2xl xl:text-3xl font-extrabold">
                        Login Now
                    </h1>
                    <div class="w-full flex-1 mt-8">
                        <form class="mx-auto my-auto max-w-xs" method="POST" action="/api/login" id="login">
                            @csrf
                            <div class="w-full">
                                <x-input
                                    required
                                    autocomplete="email"
                                    name="email"
                                    type="email"
                                    placeholder="Email"
                                    aria-describedby="email-error" />
                                <p id="email-error" class="hidden mt-2 text-sm text-red-600"></p>
                            </div>
                            <div class="w-full">
                                <x-input
                                    required
                                    autocomplete="current-password"
                                    name="password"
                                    type="password"
                                    placeholder="Password"
                                    class="mt-5"
                                    aria-describedby="password-error" />
                                <p id="password-error" class="hidden mt-2 text-sm text-red-600"></p>
                            </div>
                            <p id="login-error" class="hidden mt-4 text-sm text-red-600" role="alert"></p>
                            <x-button
                                type="submit"
                                class="mt-5 w-full py-4">
                                Login
                            </x-button>
                            <p class="mt-6 text-xs text-gray-600 text-center">
                                Don't have Account ?
                                <a href="/signup" class="border-b border-gray-500 border-dotted">
                                    Sign Up
                                </a>
                                now
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.querySelector('#login')?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const form = event.currentTarget;
        const errorMessage = form.querySelector('#login-error');
        const submitButton = form.querySelector('button[type="submit"]');

        const fieldErrors = {
            email: form.querySelector('#email-error'),
            password: form.querySelector('#password-error'),
        };

        errorMessage.textContent = '';
        errorMessage.classList.add('hidden');

        Object.values(fieldErrors).forEach((fieldError) => {
            fieldError.textContent = '';
            fieldError.classList.add('hidden');
        });

        submitButton.disabled = true;

        try {
            const formData = new FormData();

            formData.append('email', form.querySelector('#email').value);
            formData.append('password', form.querySelector('#password').value);
            formData.append('_token', form.querySelector('input[name="_token"]')?.value ?? '');

            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': formData.get('_token'),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
                credentials: 'same-origin',
            });

            const payload = await response.json();

            if (!response.ok) {
                if (payload.errors) {
                    Object.entries(payload.errors).forEach(([field, messages]) => {
                        const fieldError = fieldErrors[field];

                        if (fieldError) {
                            fieldError.textContent = messages[0];
                            fieldError.classList.remove('hidden');
                        }
                    });

                    return;
                }

                throw new Error(payload.message || 'Unable to log in. Please try again.');
            }

            window.location.assign(
                payload.user?.role === 'admin' ? '/admin/dashboard' : '/'
            );
        } catch (error) {
            errorMessage.textContent = error instanceof Error
                ? error.message
                : 'Unable to log in. Please try again.';

            errorMessage.classList.remove('hidden');
        } finally {
            submitButton.disabled = false;
        }
    });
</script>
@endsection
