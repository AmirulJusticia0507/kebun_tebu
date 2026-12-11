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
          <p class="mt-2 text-gray-600">
            Masuk dengan Keycloak. OTP atau passkey terdaftar akan diminta sebagai
            faktor verifikasi.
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
