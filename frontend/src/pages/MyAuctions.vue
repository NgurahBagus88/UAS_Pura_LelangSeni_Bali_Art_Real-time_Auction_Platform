<script setup>
import { onMounted, computed, ref } from 'vue';
import { useAuctionsStore } from '../stores/auctions';
import { useAuthStore } from '../stores/auth';

const auctionsStore = useAuctionsStore();
const authStore = useAuthStore();

const currentUserId = computed(() => authStore.user?.id);
const myAuctions = computed(() => auctionsStore.myAuctions);
const message = ref('');

const fetchMyAuctionsList = () => {
  auctionsStore.fetchMyAuctions();
};

const handleDelete = async (id) => {
  if (confirm('Apakah Anda yakin ingin menghapus lelang yang dijadwalkan ini?')) {
    try {
      await auctionsStore.deleteAuction(id);
      message.value = 'Lelang berhasil dihapus.';
      setTimeout(() => { message.value = ''; }, 3000);
    } catch (e) {
      console.error(e);
    }
  }
};

onMounted(() => {
  fetchMyAuctionsList();
});
</script>

<template>
  <div class="my-auctions-page">
    <div class="dashboard-header mb-5">
      <div>
        <h1 class="title font-heading mb-1">Dashboard Lelang Saya</h1>
        <p class="subtitle text-secondary">Kelola daftar lelang dan pantau hasil penawaran karya seni Anda.</p>
      </div>
      <router-link :to="{ name: 'auction-create' }" class="btn btn-primary">
        + Daftarkan Karya Baru
      </router-link>
    </div>

    <!-- Alert banner -->
    <div v-if="message" class="alert-success mb-4 text-left">
      {{ message }}
    </div>

    <!-- Loading -->
    <div v-if="auctionsStore.loading" class="loading-state">
      <div class="spinner"></div>
      <p class="mt-2 text-secondary font-heading">Memuat Koleksi Anda...</p>
    </div>

    <!-- Empty state -->
    <div v-else-if="myAuctions.length === 0" class="empty-state glass-panel">
      <div class="empty-icon">🎨</div>
      <h3 class="font-heading mb-2">Anda Belum Menjual Barang</h3>
      <p class="text-secondary mb-4">Mulai tawarkan lukisan, patung, atau kerajinan tangan Bali Anda kepada para kolektor.</p>
      <router-link :to="{ name: 'auction-create' }" class="btn btn-primary">
        Daftarkan Karya Seni
      </router-link>
    </div>

    <!-- Listings Table/Grid -->
    <div v-else class="listings-table-container glass-panel">
      <table class="listings-table">
        <thead>
          <tr>
            <th class="font-heading">Karya Seni</th>
            <th class="font-heading">Status</th>
            <th class="font-heading text-right">Harga Saat Ini</th>
            <th class="font-heading text-center">Bids</th>
            <th class="font-heading">Pemenang</th>
            <th class="font-heading text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="auction in myAuctions" :key="auction.id">
            <!-- Title and thumbnail -->
            <td>
              <div class="art-thumbnail-cell">
                <img 
                  :src="auction.images?.[0]?.path || 'https://placehold.co/100x80/222/d4af37?text=Bali+Art'" 
                  class="thumb-img" 
                />
                <div class="art-info">
                  <router-link :to="{ name: 'auction-detail', params: { id: auction.id } }" class="art-title font-heading">
                    {{ auction.title }}
                  </router-link>
                  <span class="art-date">Ends: {{ new Date(auction.end_time).toLocaleDateString('id-ID') }}</span>
                </div>
              </div>
            </td>
            
            <!-- Status -->
            <td>
              <span class="status-badge-inline" :class="auction.status">
                {{ auction.status === 'scheduled' ? 'Dijadwalkan' : auction.status === 'active' ? 'Aktif' : 'Selesai' }}
              </span>
            </td>

            <!-- Price -->
            <td class="text-right font-heading font-semibold">
              Rp {{ Number(auction.current_price).toLocaleString('id-ID') }}
            </td>

            <!-- Bids Count -->
            <td class="text-center">
              {{ auction.bids_count ?? 0 }}
            </td>

            <!-- Winner -->
            <td>
              <span v-if="auction.winner" class="winner-name">
                🏆 {{ auction.winner.name }}
              </span>
              <span v-else-if="auction.status === 'ended'" class="text-muted">
                Tidak ada bid
              </span>
              <span v-else class="text-muted">
                -
              </span>
            </td>

            <!-- Action buttons -->
            <td class="text-right">
              <div class="actions-cell">
                <router-link :to="{ name: 'auction-detail', params: { id: auction.id } }" class="btn-action view">
                  👁️ Detail
                </router-link>
                
                <template v-if="auction.status === 'scheduled'">
                  <router-link :to="{ name: 'auction-edit', params: { id: auction.id } }" class="btn-action edit">
                    ✏️ Edit
                  </router-link>
                  <button @click="handleDelete(auction.id)" class="btn-action delete">
                    🗑️ Hapus
                  </button>
                </template>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.my-auctions-page {
  padding: 40px 24px;
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  text-align: left;
}

@media (max-width: 768px) {
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }
}

.title {
  font-size: 30px;
  font-weight: 700;
  color: white;
}

.subtitle {
  font-size: 14px;
}

.mb-5 { margin-bottom: 32px; }
.mb-4 { margin-bottom: 24px; }
.mb-2 { margin-bottom: 8px; }
.mt-2 { margin-top: 8px; }
.text-right { text-align: right; }
.text-center { text-align: center; }
.font-semibold { font-weight: 600; }

.alert-success {
  background: rgba(16, 185, 129, 0.1);
  border: 1px solid rgba(16, 185, 129, 0.3);
  color: #a7f3d0;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 13px;
}

/* Listings Table */
.listings-table-container {
  overflow-x: auto;
  border-radius: 12px;
}

.listings-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.listings-table th,
.listings-table td {
  padding: 16px 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.listings-table th {
  background: rgba(255, 255, 255, 0.02);
  color: var(--text-secondary);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.listings-table tr:hover td {
  background: rgba(255, 255, 255, 0.01);
}

.art-thumbnail-cell {
  display: flex;
  align-items: center;
  gap: 14px;
}

.thumb-img {
  width: 60px;
  height: 45px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.art-info {
  display: flex;
  flex-direction: column;
}

.art-title {
  color: white;
  font-weight: 600;
  text-decoration: none;
  font-size: 15px;
}

.art-title:hover {
  color: var(--gold-primary);
}

.art-date {
  font-size: 11px;
  color: var(--text-muted);
}

.status-badge-inline {
  display: inline-flex;
  font-size: 11px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 20px;
  text-transform: uppercase;
  color: white;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.status-badge-inline.scheduled {
  border-color: rgba(59, 130, 246, 0.3);
  color: #93c5fd;
  background: rgba(59, 130, 246, 0.05);
}

.status-badge-inline.active {
  border-color: rgba(16, 185, 129, 0.3);
  color: #a7f3d0;
  background: rgba(16, 185, 129, 0.05);
}

.status-badge-inline.ended {
  border-color: rgba(239, 68, 68, 0.3);
  color: #fca5a5;
  background: rgba(239, 68, 68, 0.05);
}

.winner-name {
  color: var(--gold-primary);
  font-weight: 600;
  font-size: 13px;
}

.actions-cell {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.btn-action {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-primary);
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s;
  display: inline-flex;
  align-items: center;
}

.btn-action:hover {
  background: rgba(255, 255, 255, 0.08);
}

.btn-action.edit:hover {
  border-color: var(--gold-primary);
  color: var(--gold-primary);
}

.btn-action.delete:hover {
  border-color: var(--accent-red);
  color: #fca5a5;
  background: rgba(239, 68, 68, 0.05);
}

/* Loading & empty states */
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

.empty-state {
  padding: 60px 40px;
  text-align: center;
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 16px;
}
</style>
