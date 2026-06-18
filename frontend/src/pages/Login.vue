<script setup>
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const credentials = reactive({
  email: '',
  password: ''
});

const localError = ref('');

const handleLogin = async () => {
  localError.value = '';
  try {
    await authStore.login(credentials);
    router.push({ name: 'auctions' });
  } catch (err) {
    localError.value = authStore.error || 'Terjadi kesalahan saat masuk.';
  }
};
</script>

<template>
  <div class="auth-page-container">
    <div class="auth-card glass-panel">
      <!-- Bali art design emblem -->
      <div class="emblem font-heading">⚜️</div>
      <h2 class="auth-title font-heading mb-1">Pura Lelang Seni</h2>
      <p class="auth-subtitle mb-4">Masuk ke Galeri Seni Realtime Bali</p>

      <form @submit.prevent="handleLogin">
        <!-- Error Alert -->
        <div v-if="localError" class="alert-error mb-4">
          {{ localError }}
        </div>

        <div class="form-group">
          <label class="form-label">Alamat Email</label>
          <input 
            v-model="credentials.email" 
            type="email" 
            class="form-input" 
            placeholder="nama@email.com" 
            required 
            :disabled="authStore.loading"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Kata Sandi</label>
          <input 
            v-model="credentials.password" 
            type="password" 
            class="form-input" 
            placeholder="Masukkan kata sandi" 
            required 
            :disabled="authStore.loading"
          />
        </div>

        <button 
          type="submit" 
          class="btn btn-primary w-full mt-2" 
          :disabled="authStore.loading"
        >
          <span v-if="authStore.loading">Sedang Masuk...</span>
          <span v-else>Masuk Galeri</span>
        </button>

        <p class="auth-footer mt-4">
          Belum punya akun kolektor? 
          <router-link :to="{ name: 'register' }" class="footer-link">Daftar Sekarang</router-link>
        </p>
      </form>
    </div>
  </div>
</template>

<style scoped>
.auth-page-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: calc(100vh - 150px);
  padding: 20px;
}

.auth-card {
  width: 100%;
  max-width: 420px;
  padding: 40px 32px;
  text-align: center;
}

.emblem {
  font-size: 36px;
  margin-bottom: 8px;
  color: var(--gold-primary);
}

.auth-title {
  font-size: 26px;
  font-weight: 700;
  color: white;
}

.auth-subtitle {
  font-size: 13px;
  color: var(--text-secondary);
}

.mb-1 { margin-bottom: 4px; }
.mb-4 { margin-bottom: 24px; }
.mt-2 { margin-top: 8px; }
.mt-4 { margin-top: 20px; }
.w-full { width: 100%; }

.alert-error {
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #fca5a5;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 13px;
  text-align: left;
}

.auth-footer {
  font-size: 13px;
  color: var(--text-secondary);
}

.footer-link {
  color: var(--gold-primary);
  text-decoration: none;
  font-weight: 600;
}

.footer-link:hover {
  color: var(--gold-light);
  text-decoration: underline;
}
</style>
