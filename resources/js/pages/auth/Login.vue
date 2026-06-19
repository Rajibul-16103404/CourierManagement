<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { register } from '@/routes';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const autoLogin = (email: string) => {
    const emailInput = document.getElementById('email') as HTMLInputElement | null;
    const passwordInput = document.getElementById('password') as HTMLInputElement | null;
    if (emailInput && passwordInput) {
        emailInput.value = email;
        emailInput.dispatchEvent(new Event('input', { bubbles: true }));
        emailInput.dispatchEvent(new Event('change', { bubbles: true }));
        
        passwordInput.value = 'password';
        passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
        passwordInput.dispatchEvent(new Event('change', { bubbles: true }));

        setTimeout(() => {
            const submitBtn = document.querySelector('button[type="submit"]') as HTMLButtonElement | null;
            if (submitBtn) {
                submitBtn.click();
            }
        }, 50);
    }
};
</script>

<template>
    <Head title="SwiftShip — Sign In" />

    <div class="min-h-screen flex bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-950">

        <!-- ── LEFT PANEL: Branding ─────────────────────────────────────────── -->
        <div class="hidden lg:flex lg:w-[55%] relative overflow-hidden flex-col items-center justify-center p-12">
            <!-- Background animated orbs -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-40 -left-40 w-[500px] h-[500px] rounded-full bg-indigo-600/20 blur-3xl animate-pulse" />
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[400px] h-[400px] rounded-full bg-purple-600/15 blur-3xl" style="animation: pulse 4s ease-in-out infinite 1s;" />
                <div class="absolute -bottom-40 -right-20 w-[450px] h-[450px] rounded-full bg-cyan-500/10 blur-3xl animate-pulse" style="animation-delay: 2s;" />
            </div>

            <!-- Grid pattern overlay -->
            <div class="absolute inset-0" style="background-image: radial-gradient(circle at 1px 1px, rgba(99,102,241,0.15) 1px, transparent 0); background-size: 36px 36px;" />

            <!-- Content -->
            <div class="relative z-10 max-w-lg text-center space-y-8">
                <!-- Logo -->
                <div class="flex flex-col items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-indigo-500/30 blur-xl scale-110" />
                        <div class="relative w-24 h-24 rounded-2xl overflow-hidden bg-white/5 border border-white/10 backdrop-blur-sm p-2">
                            <img src="/images/logo.png" alt="SwiftShip" class="w-full h-full object-contain" />
                        </div>
                    </div>
                    <div>
                        <h1 class="text-5xl font-black tracking-tight bg-gradient-to-r from-white via-indigo-200 to-cyan-300 bg-clip-text text-transparent">
                            SwiftShip
                        </h1>
                        <p class="text-indigo-300/70 text-sm font-medium tracking-wider uppercase mt-1">
                            Courier Management Platform
                        </p>
                    </div>
                </div>

                <!-- Tagline -->
                <p class="text-xl text-slate-300/90 leading-relaxed font-light">
                    Manage your entire courier operation — from booking to doorstep delivery — in one powerful platform.
                </p>

                <!-- Feature pills -->
                <div class="flex flex-wrap justify-center gap-3">
                    <span v-for="f in ['Live Tracking', 'OTP Delivery', 'Multi-Branch', 'Smart Routing', 'Role-Based Access']" :key="f"
                        class="px-3 py-1.5 rounded-full bg-white/5 border border-white/10 text-xs text-indigo-200 font-medium backdrop-blur-sm">
                        ✦ {{ f }}
                    </span>
                </div>

                <!-- Stats row -->
                <div class="grid grid-cols-3 gap-4 mt-4">
                    <div v-for="stat in [{value:'50K+', label:'Deliveries'}, {value:'99.2%', label:'On Time'}, {value:'24/7', label:'Support'}]"
                        :key="stat.label"
                        class="p-4 rounded-xl bg-white/5 border border-white/10 backdrop-blur-sm text-center">
                        <div class="text-2xl font-black text-white">{{ stat.value }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">{{ stat.label }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── RIGHT PANEL: Login Form ──────────────────────────────────────── -->
        <div class="flex-1 flex items-center justify-center p-6 lg:p-12">
            <div class="w-full max-w-[420px] space-y-8">

                <!-- Mobile logo (small screens only) -->
                <div class="flex items-center gap-3 lg:hidden">
                    <img src="/images/logo.png" alt="SwiftShip" class="w-10 h-10 object-contain" />
                    <span class="text-2xl font-black text-white tracking-tight">SwiftShip</span>
                </div>

                <!-- Card -->
                <div class="bg-white/5 backdrop-blur-xl border border-white/10 rounded-2xl p-8 shadow-2xl">
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-white">Welcome back 👋</h2>
                        <p class="text-slate-400 text-sm mt-1">Sign in to your SwiftShip account</p>
                    </div>

                    <!-- Status message -->
                    <div v-if="status" class="mb-4 rounded-lg bg-green-500/10 border border-green-500/20 px-4 py-3 text-sm text-green-400">
                        {{ status }}
                    </div>

                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password']"
                        v-slot="{ errors, processing }"
                        class="space-y-5"
                    >
                        <!-- Email -->
                        <div class="space-y-1.5">
                            <Label for="email" class="text-slate-300 text-sm font-medium">Email address</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autofocus
                                :tabindex="1"
                                autocomplete="email"
                                placeholder="you@example.com"
                                class="bg-white/5 border-white/10 text-white placeholder:text-slate-500 focus:border-indigo-500 focus:ring-indigo-500/30 h-11"
                            />
                            <InputError :message="errors.email" />
                        </div>

                        <!-- Password -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <Label for="password" class="text-slate-300 text-sm font-medium">Password</Label>
                                <a v-if="canResetPassword" href="/forgot-password"
                                    class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors" :tabindex="5">
                                    Forgot password?
                                </a>
                            </div>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                :tabindex="2"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="bg-white/5 border-white/10 text-white placeholder:text-slate-500 focus:border-indigo-500 h-11"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <!-- Remember me -->
                        <Label for="remember" class="flex items-center gap-2.5 cursor-pointer">
                            <Checkbox id="remember" name="remember" :tabindex="3"
                                class="border-white/20 data-[state=checked]:bg-indigo-600 data-[state=checked]:border-indigo-600" />
                            <span class="text-sm text-slate-400">Remember me for 30 days</span>
                        </Label>

                        <!-- Submit -->
                        <Button
                            type="submit"
                            :tabindex="4"
                            :disabled="processing"
                            class="w-full h-11 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold rounded-xl border-0 shadow-lg shadow-indigo-500/25 transition-all duration-200 hover:shadow-indigo-500/40 hover:scale-[1.01]"
                        >
                            <Spinner v-if="processing" class="mr-2" />
                            <span>{{ processing ? 'Signing in...' : 'Sign in to SwiftShip' }}</span>
                        </Button>
                    </Form>
                </div>

                <!-- Demo credentials -->
                <div class="bg-white/3 border border-white/8 rounded-xl p-4 space-y-2">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Demo Accounts (Click to Login)</p>
                    <div class="grid grid-cols-1 gap-1 text-xs text-slate-400">
                        <div @click="autoLogin('superadmin@swiftship.com')" class="flex justify-between hover:bg-white/5 hover:text-slate-200 cursor-pointer rounded px-2 py-1.5 transition-colors"><span class="text-slate-300 font-medium">Super Admin</span><span class="font-mono">superadmin@swiftship.com</span></div>
                        <div @click="autoLogin('admin@swiftship.com')" class="flex justify-between hover:bg-white/5 hover:text-slate-200 cursor-pointer rounded px-2 py-1.5 transition-colors"><span class="text-slate-300 font-medium">Admin</span><span class="font-mono">admin@swiftship.com</span></div>
                        <div @click="autoLogin('manager.dhaka@swiftship.com')" class="flex justify-between hover:bg-white/5 hover:text-slate-200 cursor-pointer rounded px-2 py-1.5 transition-colors"><span class="text-slate-300 font-medium">Branch Mgr</span><span class="font-mono">manager.dhaka@swiftship.com</span></div>
                        <div @click="autoLogin('rider1@swiftship.com')" class="flex justify-between hover:bg-white/5 hover:text-slate-200 cursor-pointer rounded px-2 py-1.5 transition-colors"><span class="text-slate-300 font-medium">Rider</span><span class="font-mono">rider1@swiftship.com</span></div>
                        <div @click="autoLogin('customer@swiftship.com')" class="flex justify-between hover:bg-white/5 hover:text-slate-200 cursor-pointer rounded px-2 py-1.5 transition-colors"><span class="text-slate-300 font-medium">Customer</span><span class="font-mono">customer@swiftship.com</span></div>
                        <div class="flex justify-between border-t border-white/5 pt-2 px-2"><span class="text-slate-400">Password (all):</span><span class="font-mono text-indigo-400">password</span></div>
                    </div>
                </div>

                <p class="text-center text-xs text-slate-500">
                    © {{ new Date().getFullYear() }} SwiftShip Courier Platform. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>
