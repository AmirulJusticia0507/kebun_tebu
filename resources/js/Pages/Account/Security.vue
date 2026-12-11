<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import { usePasskeyRegister } from "@laravel/passkeys/vue";
import AppLayout from "@/Layouts/AppLayout.vue";

defineProps({
  user: Object,
  passkeys: Array,
});

const passkeyName = ref("Perangkat saya");
const notice = ref("");
const deletionError = ref("");
const deletingId = ref(null);

const {
  register,
  isLoading: registering,
  error: registrationError,
  isSupported,
} = usePasskeyRegister({
  onSuccess: () => {
    notice.value = "Passkey berhasil ditambahkan ke akun ini.";
    router.reload({ only: ["passkeys"] });
  },
});

const addPasskey = async () => {
  notice.value = "";
  await register(passkeyName.value.trim());
};

const removePasskey = async (passkey) => {
  if (!window.confirm(`Hapus passkey “${passkey.name}” dari akun ini?`)) return;

  deletingId.value = passkey.id;
  deletionError.value = "";

  try {
    await window.axios.delete(`/user/passkeys/${passkey.id}`);
    notice.value = "Passkey berhasil dihapus.";
    router.reload({ only: ["passkeys"] });
  } catch {
    deletionError.value = "Passkey gagal dihapus. Coba lagi.";
  } finally {
    deletingId.value = null;
  }
};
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
          Tambahkan passkey agar bisa masuk memakai sidik jari, pengenalan wajah,
          PIN, atau kunci layar perangkat.
        </p>
      </header>

      <section class="glass-panel space-y-5 rounded-2xl border border-slate-800 p-5 sm:p-6">
        <div>
          <h2 class="font-bold text-slate-100">Daftarkan perangkat ini</h2>
          <p class="mt-1 text-sm text-slate-400">
            Kami tidak menerima atau menyimpan data sidik jari. Verifikasi
            dilakukan oleh Android/browser; server hanya menyimpan public key.
          </p>
        </div>

        <div class="space-y-2">
          <label for="passkey-name" class="label">Nama perangkat</label>
          <input
            id="passkey-name"
            v-model="passkeyName"
            class="input"
            maxlength="100"
            placeholder="Contoh: HP kebun saya"
          />
        </div>

        <button
          type="button"
          class="btn-primary px-5 py-3"
          :disabled="registering || !isSupported || !passkeyName.trim()"
          @click="addPasskey"
        >
          {{ registering ? "Menunggu verifikasi perangkat..." : "Daftarkan passkey" }}
        </button>

        <p v-if="!isSupported" class="text-sm text-amber-300">
          Browser ini belum mendukung passkey atau halaman tidak dibuka melalui
          HTTPS. Untuk pengembangan, gunakan alamat localhost.
        </p>
        <p v-if="registrationError" class="text-sm text-rose-300" role="alert">
          {{ registrationError }}
        </p>
        <p v-if="deletionError" class="text-sm text-rose-300" role="alert">
          {{ deletionError }}
        </p>
        <p v-if="notice" class="text-sm text-emerald-300" role="status">
          {{ notice }}
        </p>
      </section>

      <section class="glass-panel rounded-2xl border border-slate-800 p-5 sm:p-6">
        <h2 class="font-bold text-slate-100">Passkey terdaftar</h2>
        <p v-if="!passkeys.length" class="mt-3 text-sm text-slate-400">
          Belum ada passkey. Daftarkan perangkat ini agar bisa mencoba login
          biometrik.
        </p>
        <ul v-else class="mt-4 divide-y divide-slate-800">
          <li
            v-for="passkey in passkeys"
            :key="passkey.id"
            class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"
          >
            <div>
              <p class="font-semibold text-slate-100">{{ passkey.name }}</p>
              <p class="mt-1 text-xs text-slate-400">
                Terdaftar {{ new Date(passkey.created_at).toLocaleString("id-ID") }}
                <span v-if="passkey.last_used_at">
                  · Terakhir digunakan
                  {{ new Date(passkey.last_used_at).toLocaleString("id-ID") }}
                </span>
              </p>
            </div>
            <button
              type="button"
              class="rounded-lg border border-rose-900/70 px-3 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-950/50 disabled:opacity-50"
              :disabled="deletingId === passkey.id"
              @click="removePasskey(passkey)"
            >
              {{ deletingId === passkey.id ? "Menghapus..." : "Hapus" }}
            </button>
          </li>
        </ul>
      </section>
    </div>
  </AppLayout>
</template>
