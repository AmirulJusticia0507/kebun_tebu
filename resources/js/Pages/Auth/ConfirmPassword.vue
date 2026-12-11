<script setup>
import { useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

defineProps({ user: Object });

const form = useForm({ password: "" });

const submit = () => {
  form.post(route("password.confirm.store"), {
    onSuccess: () => form.reset(),
  });
};
</script>

<template>
  <AppLayout title="Konfirmasi Kata Sandi" :user="user">
    <div class="flex min-h-[calc(100vh-4rem)] items-center justify-center px-4">
      <section class="card w-full max-w-md space-y-5 p-7">
        <div>
          <h1 class="text-xl font-bold text-gray-900">Konfirmasi akun</h1>
          <p class="mt-2 text-sm text-gray-600">
            Masukkan kata sandi sebelum mendaftarkan atau menghapus passkey.
          </p>
        </div>
        <form class="space-y-4" @submit.prevent="submit">
          <div>
            <label for="password" class="label">Kata sandi</label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              autocomplete="current-password"
              class="input"
              required
              autofocus
            />
            <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
              {{ form.errors.password }}
            </p>
          </div>
          <button class="btn-primary w-full py-3" :disabled="form.processing">
            {{ form.processing ? "Memeriksa..." : "Konfirmasi" }}
          </button>
        </form>
      </section>
    </div>
  </AppLayout>
</template>
