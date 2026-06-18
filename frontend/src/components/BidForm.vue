<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  auction: {
    type: Object,
    required: true
  },
  currentUserId: {
    type: [Number, String],
    default: null
  },
  loading: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['submit-bid', 'buy-now']);

const bidAmount = ref(null);
const clientError = ref('');

const isOwner = computed(() => {
  return props.currentUserId && props.auction.user_id === props.currentUserId;
});

const minBidAmount = computed(() => {
  const current = Number(props.auction.current_price);
  const increment = Number(props.auction.bid_increment);
  const starting = Number(props.auction.starting_price);
  
  if (props.auction.bids_count === 0) {
    return starting;
  }
  return current + increment;
});

// Set default bid amount to minimum required
const resetBidAmount = () => {
  bidAmount.value = minBidAmount.value;
};

// Reset on mount and when current price changes (due to other real-time bids)
watch(() => props.auction.current_price, () => {
  resetBidAmount();
}, { immediate: true });

const submitBid = () => {
  clientError.value = '';
  
  if (!bidAmount.value || isNaN(bidAmount.value)) {
    clientError.value = 'Masukkan nominal penawaran yang valid.';
    return;
  }
  
  if (bidAmount.value < minBidAmount.value) {
    clientError.value = `Penawaran minimal adalah Rp ${minBidAmount.value.toLocaleString('id-ID')}`;
    return;
  }

  emit('submit-bid', bidAmount.value);
};

const triggerBuyNow = () => {
  if (confirm(`Apakah Anda yakin ingin membeli barang ini sekarang seharga Rp ${Number(props.auction.buy_now_price).toLocaleString('id-ID')}? Lelang akan otomatis berakhir.`)) {
    emit('buy-now');
  }
};
</script>

<template>
  <div class="bid-form-container">
    <!-- Owner warning -->
    <div v-if="isOwner" class="alert-box info-box">
      <span class="icon">ℹ️</span>
      <p>Ini adalah lelang Anda sendiri. Anda tidak dapat menawar barang sendiri.</p>
    </div>

    <!-- Live Auction Closed -->
    <div v-else-if="auction.status === 'ended'" class="alert-box ended-box">
      <span class="icon">🔒</span>
      <p>Lelang telah berakhir. Penawaran ditutup.</p>
    </div>

    <!-- Auction Scheduled -->
    <div v-else-if="auction.status === 'scheduled'" class="alert-box scheduled-box">
      <span class="icon">📅</span>
      <p>Lelang belum dimulai. Silakan tunggu hingga waktu pembukaan.</p>
    </div>

    <!-- Active Bidding controls -->
    <div v-else class="bidding-box">
      <h3 class="box-title font-heading mb-4">Ajukan Penawaran</h3>
      
      <form @submit.prevent="submitBid" class="form-layout">
        <div class="input-row">
          <div class="input-with-label">
            <span class="prefix">Rp</span>
            <input 
              v-model.number="bidAmount" 
              type="number" 
              :step="auction.bid_increment"
              :min="minBidAmount"
              class="form-input bid-input" 
              placeholder="Nominal bid"
              required
              :disabled="loading"
            />
          </div>
          <button 
            type="submit" 
            class="btn btn-primary bid-submit-btn"
            :disabled="loading"
          >
            <span v-if="loading">Mengirim...</span>
            <span v-else>Bid Sekarang</span>
          </button>
        </div>
        
        <p class="min-bid-hint">
          Penawaran minimal: <strong>Rp {{ minBidAmount.toLocaleString('id-ID') }}</strong> 
          (Kelipatan kelipatan Rp {{ Number(auction.bid_increment).toLocaleString('id-ID') }})
        </p>

        <p v-if="clientError" class="error-text mt-2">{{ clientError }}</p>
      </form>

      <!-- Buy Now Option (Bonus) -->
      <div v-if="auction.buy_now_price" class="buy-now-section">
        <div class="buy-now-divider">
          <span>atau beli instan</span>
        </div>
        <button 
          @click="triggerBuyNow" 
          class="btn buy-now-btn"
          :disabled="loading"
        >
          Beli Sekarang - Rp {{ Number(auction.buy_now_price).toLocaleString('id-ID') }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bid-form-container {
  width: 100%;
}

/* =========================
   ALERTS
========================= */

.alert-box {
  display: flex;
  align-items: center;
  padding: 18px 20px;
  border-left: 4px solid;
  background: rgba(255,255,255,0.02);
}

.alert-box p {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
}

.icon {
  display: none;
}

.info-box {
  border-color: #3b82f6;
  color: #bfdbfe;
}

.ended-box {
  border-color: #dc2626;
  color: #fca5a5;
}

.scheduled-box {
  border-color: #f59e0b;
  color: #fde68a;
}

/* =========================
   MAIN BOX
========================= */

.bidding-box {
  border: 1px solid rgba(255,255,255,0.08);
  background: #17191f;
  padding: 28px;
}

.box-title {
  font-size: 20px;
  font-weight: 600;
  margin-bottom: 20px;
}

.form-layout {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

/* =========================
   INPUT AREA
========================= */

.input-row {
  display: flex;
  gap: 12px;
}

.input-with-label {
  position: relative;
  flex: 1;
}

.prefix {
  position: absolute;
  left: 18px;
  top: 50%;
  transform: translateY(-50%);

  font-size: 15px;
  font-weight: 600;
  color: #9ca3af;
}

.bid-input {
  width: 100%;
  height: 54px;

  padding-left: 52px !important;

  border: 1px solid rgba(255,255,255,0.1);
  background: #111318;

  color: white;

  font-size: 17px;
  font-weight: 600;

  transition: all .2s ease;
}

.bid-input:focus {
  outline: none;
  border-color: #d4af37;
}

.bid-input:disabled {
  opacity: .6;
}

/* =========================
   BID BUTTON
========================= */

.bid-submit-btn {
  min-width: 160px;
  height: 54px;

  background: #d4af37;
  color: #111;

  border: none;

  font-weight: 700;
  font-size: 14px;

  transition: .2s ease;
}

.bid-submit-btn:hover:not(:disabled) {
  opacity: .9;
}

.bid-submit-btn:disabled {
  opacity: .6;
  cursor: not-allowed;
}

/* =========================
   HINT
========================= */

.min-bid-hint {
  margin-top: 6px;

  font-size: 13px;
  line-height: 1.6;

  color: #9ca3af;
}

.min-bid-hint strong {
  color: white;
}

.error-text {
  color: #ef4444;
  font-size: 13px;
  font-weight: 500;
}

.mt-2 {
  margin-top: 8px;
}

/* =========================
   BUY NOW
========================= */

.buy-now-section {
  margin-top: 28px;
}

.buy-now-divider {
  display: flex;
  align-items: center;

  margin-bottom: 18px;

  color: #6b7280;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 2px;
}

.buy-now-divider::before,
.buy-now-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: rgba(255,255,255,0.08);
}

.buy-now-divider::before {
  margin-right: 12px;
}

.buy-now-divider::after {
  margin-left: 12px;
}

.buy-now-btn {
  width: 100%;
  height: 52px;

  background: transparent;
  color: #d4af37;

  border: 1px solid rgba(212,175,55,0.35);

  font-weight: 600;

  transition: all .2s ease;
}

.buy-now-btn:hover:not(:disabled) {
  background: rgba(212,175,55,0.08);
  border-color: #d4af37;
}

.buy-now-btn:disabled {
  opacity: .6;
}

/* =========================
   MOBILE
========================= */

@media (max-width: 768px) {
  .bidding-box {
    padding: 20px;
  }

  .input-row {
    flex-direction: column;
  }

  .bid-submit-btn {
    width: 100%;
  }
}
</style>
