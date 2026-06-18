<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuctionsStore } from '../stores/auctions';
import { useAuthStore } from '../stores/auth';
import { getEcho } from '../echo';
import CountdownTimer from '../components/CountdownTimer.vue';
import BidForm from '../components/BidForm.vue';
import BidList from '../components/BidList.vue';
import WinnerAnnouncement from '../components/WinnerAnnouncement.vue';

const route = useRoute();
const router = useRouter();
const auctionsStore = useAuctionsStore();
const authStore = useAuthStore();

const auctionId = route.params.id;
const activeViewersCount = ref(1);
const bidLoading = ref(false);
const serverError = ref('');
const successMessage = ref('');
const activeImageIndex = ref(0);

const auction = computed(() => auctionsStore.currentAuction);
const currentUserId = computed(() => authStore.user?.id);

const formattedStartingPrice = computed(() => {
  if (!auction.value) return '0';
  return Number(auction.value.starting_price).toLocaleString('id-ID');
});

const formattedIncrement = computed(() => {
  if (!auction.value) return '0';
  return Number(auction.value.bid_increment).toLocaleString('id-ID');
});

// Setup Laravel Echo websocket listeners
const setupWebSockets = () => {
  const echo = getEcho();
  if (!echo) return;

  // 1. Subscribe to public/private auction updates channel
  echo.private(`auction.${auctionId}`)
    .listen('BidPlaced', (e) => {
      console.log('Realtime Bid Placed:', e);
      if (auction.value) {
        auction.value.current_price = e.highest_bid;
        auction.value.bids_count = e.bids_count;
        auction.value.end_time = e.ends_at;

        // Fetch or simulate pushing the new bid
        // We can push a synthetic bid first or quickly refetch bids
        const newBid = {
          id: Date.now(),
          amount: e.highest_bid,
          created_at: new Date().toISOString(),
          status: 'active',
          user: { name: e.bidder_name }
        };

        // Mark previous bids as outbid locally
        auction.value.bids.forEach(b => b.status = 'outbid');
        auction.value.bids.unshift(newBid);

        // Flash message
        showToast(`Penawaran baru masuk: Rp ${Number(e.highest_bid).toLocaleString('id-ID')} dari ${e.bidder_name}!`);
      }
    })
    .listen('AuctionEnded', (e) => {
      console.log('Realtime Auction Ended:', e);
      if (auction.value) {
        auction.value.status = 'ended';
        auction.value.winner_id = e.winner_id;
        auction.value.winner = e.winner_name ? { name: e.winner_name } : null;
        auction.value.current_price = e.final_price;
      }
    });

  // 2. Join presence channel to track active readers/viewers (Bonus Feature)
  echo.join(`presence-auction.${auctionId}`)
    .here((users) => {
      activeViewersCount.value = users.length;
    })
    .joining((user) => {
      activeViewersCount.value++;
    })
    .leaving((user) => {
      activeViewersCount.value = Math.max(1, activeViewersCount.value - 1);
    });
};

const disconnectWebSockets = () => {
  const echo = getEcho();
  if (echo) {
    echo.leave(`auction.${auctionId}`);
    echo.leave(`presence-auction.${auctionId}`);
  }
};

const handleBidSubmit = async (amount) => {
  if (!authStore.isAuthenticated) {
    router.push({ name: 'login' });
    return;
  }

  bidLoading.value = ref(true).value;
  serverError.value = '';
  successMessage.value = '';

  try {
    const response = await auctionsStore.placeBid(auctionId, amount);
    successMessage.value = response.message;
    // Store updates local state inside the store action, Echo handles broadcasting
  } catch (err) {
    serverError.value = auctionsStore.error || 'Gagal mengajukan penawaran.';
  } finally {
    bidLoading.value = false;
  }
};

const handleBuyNowSubmit = async () => {
  if (!authStore.isAuthenticated) {
    router.push({ name: 'login' });
    return;
  }

  bidLoading.value = true;
  serverError.value = '';
  successMessage.value = '';

  try {
    const response = await auctionsStore.buyNow(auctionId);
    successMessage.value = response.message;
  } catch (err) {
    serverError.value = auctionsStore.error || 'Gagal melakukan pembelian langsung.';
  } finally {
    bidLoading.value = false;
  }
};

// Toast notification helper
const toastMsg = ref('');
const showToastMsg = ref(false);
const showToast = (msg) => {
  toastMsg.value = msg;
  showToastMsg.value = true;
  setTimeout(() => {
    showToastMsg.value = false;
  }, 4000);
};

// Handle scheduled time transition locally
const handleTimeUp = () => {
  if (auction.value && auction.value.status === 'active') {
    // We let the scheduler do the DB update, but visually end it
    auction.value.status = 'ended';
  }
};

onMounted(async () => {
  try {
    await auctionsStore.fetchAuction(auctionId);
    setupWebSockets();
  } catch (err) {
    console.error('Failed loading auction:', err);
  }
});

onUnmounted(() => {
  disconnectWebSockets();
});
const apiUrl = import.meta.env.VITE_URL

</script>

<template>
  <div class="detail-page">
    <!-- Inline Toast notification -->
    <div v-if="showToastMsg" class="inline-toast font-heading">
      🔔 {{ toastMsg }}
    </div>

    <div v-if="auctionsStore.loading && !auction" class="loading-state">
      <div class="spinner"></div>
      <p class="mt-2 text-secondary font-heading">Memuat Koleksi Masterpiece...</p>
    </div>

    <div v-else-if="!auction" class="empty-state glass-panel">
      <h3>Karya Seni Tidak Ditemukan</h3>
      <p class="text-secondary mt-2">Lelang mungkin telah dihapus oleh pemiliknya.</p>
      <router-link :to="{ name: 'auctions' }" class="btn btn-primary mt-4">Kembali ke Galeri</router-link>
    </div>

    <div v-else class="content-layout">
      <!-- Back button and title -->
      <div class="header-nav mb-4">
        <router-link :to="{ name: 'auctions' }" class="back-link">&larr; Kembali ke Galeri</router-link>
        
        <div class="viewers-badge font-heading">
          👁️ {{ activeViewersCount }} sedang melihat
        </div>
      </div>

      <div class="detail-grid">
        <!-- Gallery & Info Panel -->
        <div class="detail-left">
          <!-- Gallery -->
          <div class="gallery-container glass-panel mb-4">
            <div class="large-preview">
              <img
                :src="
                  auction.images?.[activeImageIndex]?.path
                    ? apiUrl + auction.images[activeImageIndex].path
                    : 'https://placehold.co/600x400/222/d4af37?text=Bali+Art'
                "
                :alt="auction.title"
                class="main-img"
              />
            </div>
            <!-- Thumbnails if multiple images exist -->
            <div v-if="auction.images && auction.images.length > 1" class="thumbnails-row mt-3">
              <div 
                v-for="(img, idx) in auction.images" 
                :key="img.id" 
                class="thumb-wrapper"
                :class="{ active: idx === activeImageIndex }"
                @click="activeImageIndex = idx"
              >
                <img :src="img.path" class="thumb-img" />
              </div>
            </div>
          </div>

          <!-- Description Info -->
          <div class="info-card glass-panel p-4 mb-4">
            <h1 class="title font-heading mb-1">{{ auction.title }}</h1>
            <p class="seller-name text-secondary mb-3">Penjual: <strong>{{ auction.user?.name }}</strong></p>
            
            <div class="spec-grid mb-3">
              <div class="spec-item">
                <span class="spec-label">Harga Awal</span>
                <span class="spec-value">Rp {{ formattedStartingPrice }}</span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Kelipatan Bid</span>
                <span class="spec-value">Rp {{ formattedIncrement }}</span>
              </div>
            </div>

            <div class="divider mb-3"></div>

            <h3 class="font-heading mb-2">Deskripsi Karya</h3>
            <p class="description-text">{{ auction.description }}</p>
          </div>
        </div>

        <!-- Bidding & Actions Panel -->
        <div class="detail-right">
          <!-- Winner Announcement banner -->
          <WinnerAnnouncement 
            v-if="auction.status === 'ended'" 
            :winner="auction.winner" 
            :price="auction.current_price"
            class="mb-4"
          />

          <!-- Countdown card -->
          <div class="countdown-card glass-panel p-4 mb-4 text-center">
            <CountdownTimer 
              :ends-at="auction.end_time" 
              :status="auction.status"
              :start-time="auction.start_time"
              @time-up="handleTimeUp"
            />
          </div>

          <!-- Bidding form -->
          <div class="bid-action-panel glass-panel p-4 mb-4">
            <!-- Alert success/error -->
            <div v-if="successMessage" class="alert-success mb-3">
              {{ successMessage }}
            </div>
            <div v-if="serverError" class="alert-error mb-3">
              {{ serverError }}
            </div>

            <BidForm 
              :auction="auction" 
              :current-user-id="currentUserId" 
              :loading="bidLoading"
              @submit-bid="handleBidSubmit"
              @buy-now="handleBuyNowSubmit"
            />
          </div>

          <!-- Bids history -->
          <div class="bids-history-panel glass-panel p-4">
            <BidList :bids="auction.bids" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.detail-page {
  padding: 40px 24px;
}

.header-nav {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.back-link {
  color: var(--gold-primary);
  text-decoration: none;
  font-weight: 500;
  font-size: 14px;
}

.back-link:hover {
  color: var(--gold-light);
  text-decoration: underline;
}

.viewers-badge {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.08);
  font-size: 12px;
  padding: 6px 12px;
  border-radius: 20px;
  color: var(--text-secondary);
}

.detail-grid {
  display: grid;
  grid-template-columns: 3fr 2fr;
  gap: 30px;
}

@media (max-width: 960px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
}

/* Left Panel */
.large-preview {
  width: 100%;
  height: 400px;
  overflow: hidden;
  border-radius: 12px;
  background: black;
  display: flex;
  align-items: center;
  justify-content: center;
}

.main-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.thumbnails-row {
  display: flex;
  gap: 12px;
  overflow-x: auto;
}

.thumb-wrapper {
  width: 70px;
  height: 50px;
  border-radius: 6px;
  overflow: hidden;
  border: 2px solid transparent;
  cursor: pointer;
  background: rgba(0, 0, 0, 0.3);
  transition: all 0.2s;
}

.thumb-wrapper.active {
  border-color: var(--gold-primary);
}

.thumb-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.p-4 { padding: 24px; }
.mb-3 { margin-bottom: 12px; }
.mb-4 { margin-bottom: 24px; }
.mt-3 { margin-top: 12px; }
.text-center { text-align: center; }

.title {
  font-size: 28px;
  font-weight: 700;
  line-height: 1.25;
}

.seller-name {
  font-size: 14px;
}

.spec-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.spec-item {
  display: flex;
  flex-direction: column;
  background: rgba(255, 255, 255, 0.02);
  border: 1px solid rgba(255, 255, 255, 0.05);
  padding: 10px 14px;
  border-radius: 8px;
}

.spec-label {
  font-size: 11px;
  color: var(--text-muted);
  text-transform: uppercase;
}

.spec-value {
  font-size: 16px;
  font-weight: 700;
  color: white;
  font-family: var(--font-heading);
}

.divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.08);
}

.description-text {
  font-size: 14px;
  color: var(--text-secondary);
  line-height: 1.6;
}

/* Alert styles */
.alert-success {
  background: rgba(16, 185, 129, 0.1);
  border: 1px solid rgba(16, 185, 129, 0.3);
  color: #a7f3d0;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 13px;
  text-align: left;
}

.alert-error {
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #fca5a5;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 13px;
  text-align: left;
}

/* Toast alert overlay */
.inline-toast {
  position: fixed;
  bottom: 24px;
  left: 24px;
  z-index: 9999;
  background: rgba(18, 20, 28, 0.9);
  border: 1px solid var(--gold-primary);
  color: white;
  padding: 14px 20px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  box-shadow: 0 10px 30px rgba(212, 175, 55, 0.15);
  animation: slide-up 0.3s forwards cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes slide-up {
  from { transform: translateY(50px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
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
}
</style>
