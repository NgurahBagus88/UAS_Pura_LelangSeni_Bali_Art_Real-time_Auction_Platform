<script setup>
import { computed, watch, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { useNotificationsStore } from './stores/notifications';
import { getEcho } from './echo';
import OutbidToast from './components/OutbidToast.vue';

const router = useRouter();
const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();

const user = computed(() => authStore.user);
const isAuthenticated = computed(() => authStore.isAuthenticated);

const handleLogout = async () => {
  try {
    await authStore.logout();
    router.push({ name: 'login' });
  } catch (e) {
    console.error('Logout error:', e);
  }
};

// Monitor the authenticated user state to manage personal notification WebSockets
watch(user, (newUser, oldUser) => {
  const echo = getEcho();
  if (!echo) return;

  // If old user channel existed, leave it
  if (oldUser) {
    echo.leave(`App.Models.User.${oldUser.id}`);
  }

  // If new user logged in, listen to their personal outbid channel
  if (newUser) {
    console.log(`Subscribing to personal channel: App.Models.User.${newUser.id}`);
    echo.private(`App.Models.User.${newUser.id}`)
      .listen('BidOutbid', (e) => {
        console.log('Outbid event received:', e);
        notificationsStore.addNotification(e);
      });
  }
}, { immediate: true });

onUnmounted(() => {
  const echo = getEcho();
  if (echo && user.value) {
    echo.leave(`App.Models.User.${user.value.id}`);
  }
});
</script>

<template>
  <div id="app">
    <!-- Navigation Header -->
    <nav class="navbar glass-panel">
      <div class="nav-container">
        <!-- Logo -->
        <router-link :to="{ name: 'auctions' }" class="nav-logo font-heading">
          <span class="logo-emblem">⚜️</span>
          <span class="logo-text gold-text">Pura Lelang Seni</span>
        </router-link>

        <!-- Menu Links -->
        <div class="nav-menu">
          <router-link :to="{ name: 'auctions' }" class="nav-item font-heading" active-class="active">
            Galeri Lelang
          </router-link>
          <router-link v-if="isAuthenticated" :to="{ name: 'my-auctions' }" class="nav-item font-heading" active-class="active">
            Lelang Saya
          </router-link>
        </div>

        <!-- Auth Actions -->
        <div class="nav-auth">
          <template v-if="isAuthenticated">
            <span class="user-greeting font-heading">
              Halo, <strong class="gold-text">{{ user?.name }}</strong>
            </span>
            <button @click="handleLogout" class="btn btn-secondary btn-sm">
              Keluar
            </button>
          </template>
          <template v-else>
            <router-link :to="{ name: 'login' }" class="nav-link font-heading">Masuk</router-link>
            <router-link :to="{ name: 'register' }" class="btn btn-primary btn-sm">Daftar</router-link>
          </template>
        </div>
      </div>
    </nav>

    <!-- Main View Wrapper -->
    <main class="main-content">
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
    </main>

    <!-- Global Outbid Toast Notifications -->
    <OutbidToast />

    <!-- Footer -->
    <footer class="footer">
      <p>&copy; 2026 Pura Lelang Seni Bali - Proyek UAS Pemrograman Berbasis Web</p>
      <p class="footer-credits mt-1 text-muted">Dibuat dengan Laravel Reverb & Vue 3 SPA</p>
    </footer>
  </div>
</template>

<style>
/* Reset and layout settings inside App.vue */
.navbar {
  position: sticky;
  top: 0;
  z-index: 1000;
  border-radius: 0 !important;
  border-inline: none !important;
  border-top: none !important;
  border-bottom: 1px solid rgba(212, 175, 55, 0.15) !important;
  background: rgba(10, 11, 16, 0.85) !important;
}

.nav-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  max-width: 1200px;
  margin: 0 auto;
  padding: 12px 24px;
  width: 100%;
}

.nav-logo {
  display: flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
  font-size: 20px;
  font-weight: 800;
}

.logo-emblem {
  font-size: 24px;
}

.nav-menu {
  display: flex;
  gap: 24px;
  align-items: center;
}

.nav-item {
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
  letter-spacing: 0.5px;
  padding: 6px 12px;
  border-radius: 6px;
  transition: all 0.2s;
}

.nav-item:hover,
.nav-item.active {
  color: var(--gold-primary);
  background: rgba(212, 175, 55, 0.05);
}

.nav-auth {
  display: flex;
  align-items: center;
  gap: 16px;
}

.user-greeting {
  font-size: 13px;
  color: var(--text-secondary);
}

.nav-link {
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
}

.nav-link:hover {
  color: white;
}

.btn-sm {
  padding: 6px 14px !important;
  font-size: 13px !important;
}

.main-content {
  flex-grow: 1;
  max-width: 1200px;
  width: 100%;
  margin: 0 auto;
}

.footer {
  padding: 24px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
  background: rgba(18, 20, 28, 0.5);
  text-align: center;
  font-size: 13px;
  color: var(--text-secondary);
}

.footer-credits {
  font-size: 11px;
}

.mt-1 { margin-top: 4px; }
</style>
