<script setup>
import { computed } from 'vue';
import { useNotificationsStore } from '../stores/notifications';

const notificationsStore = useNotificationsStore();
const notifications = computed(() => notificationsStore.notifications);

const remove = (id) => {
  notificationsStore.removeNotification(id);
};
</script>

<template>
  <div class="toast-container">
    <transition-group name="toast-list">
      <div 
        v-for="toast in notifications" 
        :key="toast.id" 
        class="toast-item glass-panel"
      >
        <div class="toast-side-stripe"></div>
        <div class="toast-content">
          <div class="toast-header">
            <span class="toast-title font-heading">TAWARAN TERLAMPAUI</span>
            <button @click="remove(toast.id)" class="close-btn">&times;</button>
          </div>
          <p class="toast-body">{{ toast.message }}</p>
          <div class="toast-actions">
            <router-link 
              :to="{ name: 'auction-detail', params: { id: toast.auction_id } }" 
              class="action-link"
              @click="remove(toast.id)"
            >
              Lihat Lelang &rarr;
            </router-link>
          </div>
        </div>
      </div>
    </transition-group>
  </div>
</template>

<style scoped>
.toast-container {
  position: fixed;
  top: 24px;
  right: 24px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 360px;
  max-width: calc(100vw - 48px);
}

.toast-item {
  position: relative;
  display: flex;
  overflow: hidden;
  border-color: rgba(239, 68, 68, 0.3);
  box-shadow: 0 10px 25px rgba(239, 68, 68, 0.15);
  animation: slide-in 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  background: rgba(18, 20, 28, 0.9);
}

.toast-side-stripe {
  width: 6px;
  background: var(--accent-red);
  box-shadow: 0 0 10px var(--accent-red);
  flex-shrink: 0;
}

.toast-content {
  padding: 16px;
  flex-grow: 1;
  text-align: left;
}

.toast-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}

.toast-title {
  font-size: 12px;
  font-weight: 700;
  color: #fca5a5;
  letter-spacing: 1px;
}

.close-btn {
  background: transparent;
  border: none;
  color: var(--text-secondary);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
  transition: color 0.2s;
}

.close-btn:hover {
  color: white;
}

.toast-body {
  font-size: 13px;
  color: var(--text-primary);
  line-height: 1.4;
}

.toast-actions {
  margin-top: 10px;
  display: flex;
  justify-content: flex-end;
}

.action-link {
  font-size: 12px;
  font-weight: 600;
  color: var(--gold-primary);
  text-decoration: none;
  transition: color 0.2s;
}

.action-link:hover {
  color: var(--gold-light);
}

/* Toast Transitions */
.toast-list-enter-from {
  opacity: 0;
  transform: translateX(100px) scale(0.9);
}
.toast-list-leave-to {
  opacity: 0;
  transform: translateX(100px) scale(0.9);
}
.toast-list-leave-active {
  position: absolute;
}

@keyframes slide-in {
  from {
    opacity: 0;
    transform: translateX(100px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}
</style>
