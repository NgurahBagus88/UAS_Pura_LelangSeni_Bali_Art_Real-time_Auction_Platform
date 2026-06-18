<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useAuctionsStore } from '../stores/auctions';
import { useAuthStore } from '../stores/auth';
import AuctionCard from '../components/AuctionCard.vue';

const auctionsStore = useAuctionsStore();
const authStore = useAuthStore();

const activeTab = ref('active'); // active, scheduled, ended, all

const auctions = computed(() => auctionsStore.auctions);
const currentUserId = computed(() => authStore.user?.id);

const fetchFilteredAuctions = () => {
  auctionsStore.fetchAuctions(activeTab.value);
};

// Refetch auctions whenever the tab filter changes
watch(activeTab, () => {
  fetchFilteredAuctions();
});

onMounted(() => {
  fetchFilteredAuctions();
});
</script>

<template>
  <div class="page-container">
    <!-- Hero Banner Section -->
    <header class="gallery-hero glass-panel mb-5">
      <div class="hero-overlay"></div>
      <div class="hero-content">
        <h1 class="hero-title font-heading mb-2">Platform Lelang Seni Bali</h1>
        <p class="hero-desc text-secondary max-w-xl mx-auto">
          Temukan lukisan klasik, patung ukiran kayu pusaka, dan kerajinan tangan terbaik dari maestro lokal Bali. Sistem penawaran realtime interaktif.
        </p>
        <div v-if="authStore.isAuthenticated" class="mt-4">
          <router-link :to="{ name: 'auction-create' }" class="btn btn-primary">
            + Buat Lelang Baru
          </router-link>
        </div>
      </div>
    </header>

    <!-- Filters and Toolbar -->
    <div class="filters-container glass-panel mb-4">
      <div class="tabs">
        <button 
          @click="activeTab = 'active'" 
          class="tab-btn font-heading" 
          :class="{ active: activeTab === 'active' }"
        >
          Sedang Berlangsung
        </button>
        <button 
          @click="activeTab = 'scheduled'" 
          class="tab-btn font-heading" 
          :class="{ active: activeTab === 'scheduled' }"
        >
          Dijadwalkan
        </button>
        <button 
          @click="activeTab = 'ended'" 
          class="tab-btn font-heading" 
          :class="{ active: activeTab === 'ended' }"
        >
          Telah Selesai
        </button>
        <button 
          @click="activeTab = 'all'" 
          class="tab-btn font-heading" 
          :class="{ active: activeTab === 'all' }"
        >
          Semua Karya
        </button>
      </div>
    </div>

    <!-- Auctions Grid -->
    <div v-if="auctionsStore.loading" class="loading-state">
      <div class="spinner"></div>
      <p class="mt-2 text-secondary font-heading">Memuat Koleksi Galeri...</p>
    </div>

    <div v-else-if="auctions.length === 0" class="empty-state glass-panel">
      <div class="empty-icon">🏜️</div>
      <h3 class="font-heading mb-2">Tidak Ada Lelang</h3>
      <p class="text-secondary mb-4">Belum ada karya seni yang terdaftar di kategori ini.</p>
      <router-link v-if="authStore.isAuthenticated" :to="{ name: 'auction-create' }" class="btn btn-primary">
        Mulai Buat Lelang
      </router-link>
    </div>

    <div v-else class="auctions-grid">
      <div v-for="auction in auctions" :key="auction.id" class="grid-item">
        <AuctionCard 
          :auction="auction" 
          :current-user-id="currentUserId"
          :show-owner-badge="true"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.page-container {
  padding: 40px 24px;
}

.gallery-hero {
  position: relative;
  width: 100%;
  padding: 60px 40px;
  background-size: cover;
  background-position: center;
  overflow: hidden;
  text-align: center;
}

.hero-overlay {
  position: absolute;
  inset: 0;
  background: rgba(10, 11, 16, 0.75);
  z-index: 1;
}

.hero-content {
  position: relative;
  z-index: 2;
}

.hero-title {
  font-size: 38px;
  font-weight: 800;
  letter-spacing: -0.5px;
  background: var(--gold-gradient);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  margin: 0;
}

.hero-desc {
  font-size: 15px;
  max-width: 650px;
  margin: 12px auto 0;
  line-height: 1.6;
}

.max-w-xl { max-width: 36rem; }
.mx-auto { margin-left: auto; margin-right: auto; }
.mb-2 { margin-bottom: 8px; }
.mb-4 { margin-bottom: 24px; }
.mb-5 { margin-bottom: 40px; }
.mt-4 { margin-top: 24px; }

/* Filter Toolbar */
.filters-container {
  padding: 10px;
}

.tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
}

.tab-btn {
  background: transparent;
  border: 1px solid transparent;
  color: var(--text-secondary);
  padding: 10px 18px;
  font-size: 13px;
  font-weight: 600;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
}

.tab-btn:hover {
  background: rgba(255, 255, 255, 0.03);
  color: white;
}

.tab-btn.active {
  background: rgba(212, 175, 55, 0.08);
  border-color: var(--gold-primary);
  color: var(--gold-primary);
}

/* Auctions Grid */
.auctions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 30px;
}

.grid-item {
  height: 100%;
}

/* Loading state */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 100px 0;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid rgba(212, 175, 55, 0.1);
  border-top-color: var(--gold-primary);
  border-radius: 50%;
  animation: spin 1s infinite linear;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Empty state */
.empty-state {
  padding: 60px 40px;
  text-align: center;
  background: rgba(255, 255, 255, 0.01);
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 16px;
}
</style>
