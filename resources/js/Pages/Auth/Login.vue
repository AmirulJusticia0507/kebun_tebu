<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";

defineProps({
  keycloakConfigured: Boolean,
  errors: Object,
});
</script>

<template>
  <AppLayout title="Masuk ke Akun" :user="null">
    <div class="min-h-[calc(100vh-4rem)] flex items-center justify-center px-4">
      <div class="w-full max-w-md">
        <div class="card p-8 text-center">
          <h1 class="text-2xl font-bold text-gray-900">Masuk ke Akun</h1>
          <div
            class="mx-auto mt-5 mb-4 flex h-20 w-20 items-center justify-center rounded-[1.6rem] bg-gradient-to-br from-emerald-50 to-teal-100 text-emerald-700 ring-1 ring-emerald-100 shadow-sm"
            aria-hidden="true"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 64 64"
              fill="none"
              class="h-14 w-14"
            >
              <path
                d="M9 54h46M13 48h38M18 42h28"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                opacity=".28"
              />
              <path
                d="M32 8c-9 0-16 7-16 16 0 12 16 28 16 28s16-16 16-28c0-9-7-16-16-16Z"
                fill="#10b981"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linejoin="round"
              />
              <circle cx="32" cy="24" r="8" fill="white" />
              <path
                d="m28.5 24 2.4 2.4 4.8-5.1"
                stroke="#059669"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
          <p class="text-sm font-semibold text-gray-700">
            Masuk untuk melaporkan kejadian lapangan
          </p>
          <p class="mt-2 text-sm text-gray-500">
            Autentikasi aman melalui Keycloak dengan OTP atau passkey.
          </p>

          <p
            v-if="errors?.keycloak"
            class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700"
            role="alert"
          >
            {{ errors.keycloak }}
          </p>

          <a
            v-if="keycloakConfigured"
            :href="route('keycloak.redirect')"
            class="btn-primary mt-6 inline-flex w-full justify-center py-3"
          >
            Lanjutkan ke Keycloak
          </a>
          <p
            v-else
            class="mt-6 rounded-lg bg-amber-50 p-3 text-sm text-amber-800"
          >
            Keycloak belum dikonfigurasi. Isi variabel KEYCLOAK di file .env dan
            jalankan layanannya melalui Docker Compose.
          </p>

          <p class="mt-5 text-sm text-gray-500">
            Pengguna baru dapat memilih Daftar di halaman login Keycloak. Reset
            kata sandi juga tersedia di sana setelah email dikonfigurasi.
          </p>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
