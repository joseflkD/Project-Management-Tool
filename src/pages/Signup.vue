<template>
    <div class="bg-background-light dark:bg-[#111621] font-display min-h-screen flex flex-col lg:flex-row">

        <!-- Left Side: Hero / Illustration -->
        <div class="hidden lg:flex w-1/2 relative flex-col justify-end p-12 bg-cover bg-center"
            style='background-image: url("https://lh3.googleusercontent.com/aida-public/AB6AXuCLNCVzqT0GE9PxUFbXB_oxbgL2LwCnX9CwJ07l2zLlIZr42-JjBeWFb1rNg6bh45C3U9MsQrPVJypA5A6DHAR3QHUnxCZUN0E8Aqs0e0IgoUcycdxRjH6DvchfSf4S0T54QcPsSFw_NDO_iNBtYJw6GPsXwKhWLSQjcXGs_s-xF4JDmxJYdNo16DAHiIDg6f4EKIX-Q8ezuZEo_DXpbwLUQlktk0LUytS9_na8D4Xg4qKEvyRC0DOv4TDgc8ngqlcqoXAckCBmkQQ");'>

            <div
                class="absolute inset-0 bg-linear-to-t from-[#111621] via-[#111621]/80 to-[#306ee8]/20 mix-blend-multiply">
            </div>
            <div class="absolute inset-0 bg-linear-to-t from-[#111621] via-transparent to-transparent"></div>

            <div class="relative z-10 max-w-lg">
                <div
                    class="mb-6 flex h-12 w-12 items-center justify-center rounded-xl bg-[#306ee8]/20 backdrop-blur-sm border border-[#306ee8]/30">
                    <span class="material-symbols-outlined text-[#306ee8] text-3xl">token</span>
                </div>
                <h1 class="text-4xl font-bold tracking-tight text-white mb-4 leading-tight">
                    Ship faster with clarity.
                </h1>
                <p class="text-lg text-gray-300 font-medium leading-relaxed">
                    Manage your projects with the ultimate developer-focused tool. Streamline workflows and collaborate
                    without friction.
                </p>
                <div class="mt-8 flex items-center gap-4">
                    <div class="flex -space-x-3">
                        <img class="h-10 w-10 rounded-full border-2 border-[#111621] object-cover"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuC9rxS3PLWuyth4aMEedF-8GxO8xDTF2hoVT4et2lTwQo1T8tU5M9YCl_5L1LF0nyzkgYsTJEawzkf-ZdSLIKFjZOLgBjXjIa3yK6fQWrwPghvbIHJswSR0-0uKH6CkWBlotBIWBW18cckrdgy8nzX2wYe13w_KiyU2NVAO0AMTbR9oh9Fcu32e0J3-pPDNhm8wXFPONdjw6IPon1_ozkEm2XrnIHJkF0YZWzeeU2W6FkxsqCS1kiwMAZ8iLyeWwcf5AQs7M9Fc99M" />
                        <img class="h-10 w-10 rounded-full border-2 border-[#111621] object-cover"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuCk9s9-1sWJ0R8oK4g2YKy_gDauP9ULk_7M4_1RX7IpvIjql9nZ_rpLgVXzWf2rh3oG7DjEwysgptObPn7SDxK3C0rMEYJP-UIa832i05g36zyi3iMvdBu70_CrNf_Va0Lp2vjIQwDPohKSXHikcaTQ8zLwxqssMRRq6VN3k8vBxMxRlgnwwHQSilq8RDJzsRaR9s8qQFlhhVWSwd5kdoubiqtjsPR0y0X2qqiCdBX26zJtBoNvMGOCupiSm33J7AJMMEA2tQq8LYo" />
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full border-2 border-[#111621] bg-[#1c1f26] text-xs font-medium text-white">
                            +2k
                        </div>
                    </div>
                    <div class="text-sm text-[#9da6b8]">
                        <span class="text-white font-semibold">4.9/5</span> from 2,000+ developer teams
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Signup Form -->
        <div
            class="flex w-full lg:w-1/2 flex-col justify-center px-4 py-12 sm:px-6 lg:px-20 xl:px-24 bg-background-light dark:bg-[#111621]">
            <div class="mx-auto w-full max-w-sm lg:w-96">

                <!-- Mobile Logo -->
                <div class="lg:hidden mb-8 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#306ee8] text-4xl">token</span>
                    <span class="text-xl font-bold text-gray-900 dark:text-white">DevFlow</span>
                </div>

                <!-- Header -->
                <div class="flex flex-col gap-2 mb-8">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                        Create your account
                    </h2>
                    <p class="text-sm text-[#9da6b8]">
                        Enter your details to sign up.
                    </p>
                </div>

                <!-- Form -->
                <form @submit.prevent="signup" class="flex flex-col gap-5">

                    <!-- Name -->
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-medium text-gray-900 dark:text-white" for="name">Full Name</label>
                        <input v-model="name" type="text" id="name" placeholder="John Doe" class="w-full rounded-lg border px-4 py-3 text-sm border-gray-300 dark:border-[#3c4453]
                          bg-white dark:bg-[#111318] text-gray-900 dark:text-white
                          placeholder-gray-400 dark:placeholder-[#9da6b8]
                          focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]" />
                    </div>

                    <!-- Email -->
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-medium text-gray-900 dark:text-white" for="email">Email
                            Address</label>
                        <input v-model="email" type="email" id="email" placeholder="name@company.com" class="w-full rounded-lg border px-4 py-3 text-sm border-gray-300 dark:border-[#3c4453]
                          bg-white dark:bg-[#111318] text-gray-900 dark:text-white
                          placeholder-gray-400 dark:placeholder-[#9da6b8]
                          focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]" />
                    </div>

                    <!-- Password -->
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-medium text-gray-900 dark:text-white" for="password">Password</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" v-model="password" id="password"
                                placeholder="••••••••" class="w-full rounded-lg border px-4 py-3 pr-10 text-sm border-gray-300 dark:border-[#3c4453]
                            bg-white dark:bg-[#111318] text-gray-900 dark:text-white
                            placeholder-gray-400 dark:placeholder-[#9da6b8]
                            focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]" />
                            <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"
                                @click="showPassword = !showPassword">
                                <span class="material-symbols-outlined text-[20px]">
                                    {{ showPassword ? 'visibility_off' : 'visibility' }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-between items-center">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" v-model="agree" class="rounded text-[#306ee8]" />
                            <span class="text-gray-700 dark:text-[#9da6b8]">I agree to the terms</span>
                        </label>
                    </div>

                    <!-- Submit -->
                    <button
                        class="bg-[#306ee8] text-white rounded-lg py-3 font-semibold hover:bg-[#2851c5] transition-colors">
                        Sign Up
                    </button>
                </form>

                <!-- Divider -->
                <div class="flex items-center gap-4 py-4">
                    <div class="grow border-t dark:border-[#3c4453]"></div>
                    <span class="text-xs text-gray-400 uppercase">Or continue with</span>
                    <div class="grow border-t dark:border-[#3c4453]"></div>
                </div>

                <!-- Social Buttons -->
                <div class="flex flex-col gap-3">
                    <button
                        class="border rounded-lg py-2.5 text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                            <path fill="#4285F4"
                                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                            <path fill="#34A853"
                                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                            <path fill="#FBBC05"
                                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                            <path fill="#EA4335"
                                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                        </svg>
                        Continue with Google
                    </button>

                    <button
                        class="border rounded-lg py-2.5 text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2">
                        <svg class="h-5 w-5 fill-current text-black dark:text-white" viewBox="0 0 24 24">
                            <path
                                d="M12 0C4.477 0 0 4.484 0 10.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0110 4.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0020 10.017C20 4.484 15.522 0 10 0z" />
                        </svg>
                        Continue with GitHub
                    </button>
                </div>

                <!-- Footer -->
                <p class="mt-8 text-center text-sm text-[#9da6b8]">
                    Already have an account?
                    <RouterLink :to="{ name: 'login' }" class="text-[#306ee8] font-medium hover:text-[#2851c5] ml-1">
                        Sign in
                    </RouterLink>
                </p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue'

const name = ref('')
const email = ref('')
const password = ref('')
const showPassword = ref(false)
const agree = ref(false)

function signup() {
    console.log('Signup attempted:', { name: name.value, email: email.value, password: password.value, agree: agree.value })
}
</script>
