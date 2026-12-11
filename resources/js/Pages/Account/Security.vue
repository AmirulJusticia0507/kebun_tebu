<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";

defineProps({
  user: Object,
  keycloakAccountUrl: String,
});
</script>

<template>
  <AppLayout title="Keamanan Akun" :user="user">
    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
      <header>
        <p class="text-xs font-bold uppercase tracking-wider text-emerald-400">
          Pengaturan akun
        </p>
        <h1 class="mt-1 text-2xl font-bold text-white">Keamanan dan passkey</h1>
        <p class="mt-2 text-sm text-slate-400">
          Kata sandi, kode OTP, dan passkey dikelola terpusat oleh Keycloak.
          Sidik jari atau kunci layar perangkat dapat dipakai sebagai faktor
          MFA.
        </p>
      </header>

      <section
        class="glass-panel space-y-5 rounded-2xl border border-slate-800 p-5 sm:p-6"
      >
        <div>
          <h2 class="font-bold text-slate-100">Kelola faktor masuk</h2>
          <p class="mt-1 text-sm text-slate-400">
            Buka pengaturan Keycloak untuk mendaftarkan passkey pada perangkat
            ini, menyiapkan aplikasi OTP, atau mengelola kata sandi. Passkey
            yang pernah didaftarkan di Kebun Tebu perlu didaftarkan ulang di
            sini.
          </p>
        </div>

        <a
          :href="keycloakAccountUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="btn-primary inline-flex px-5 py-3"
        >
          Buka pengaturan keamanan Keycloak
        </a>

        <p class="text-xs text-slate-500">
          Gunakan perangkat dan browser yang sama dengan saat masuk ke Kebun
          Tebu. Untuk fingerprint, perangkat harus mendukung WebAuthn/platform
          passkey.
        </p>
      </section>
    </div>
  </AppLayout>
</template>
