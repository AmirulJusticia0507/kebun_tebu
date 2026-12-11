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
          <div class="mt-3 flex items-center justify-center gap-2 text-gray-700">
            <span
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"
              aria-hidden="true"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                class="h-5 w-5"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M19.5 10.5c0 5.25-7.5 11.25-7.5 11.25S4.5 15.75 4.5 10.5a7.5 7.5 0 1 1 15 0Z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="m9.75 10.5 1.5 1.5 3-3"
                />
              </svg>
            </span>
            <span class="text-sm font-medium">Masuk untuk melaporkan kejadian lapangan</span>
          </div>
          <p class="mt-2 text-sm text-gray-500">
            Autentikasi aman melalui Keycloak dengan OTP atau passkey.
          </p>

          <p v-if="errors?.keycloak" class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">
            {{ errors.keycloak }}
          </p>

          <a
            v-if="keycloakConfigured"
            :href="route('keycloak.redirect')"
            class="btn-primary mt-6 inline-flex w-full justify-center py-3"
          >
            Lanjutkan ke Keycloak
          </a>
          <p v-else class="mt-6 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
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
