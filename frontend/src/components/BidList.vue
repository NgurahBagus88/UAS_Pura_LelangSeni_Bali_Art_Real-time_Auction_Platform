<script setup>
import { computed } from 'vue';

const props = defineProps({
  bids: {
    type: Array,
    required: true
  }
});

const sortedBids = computed(() => {
  return [...props.bids].sort((a, b) => Number(b.amount) - Number(a.amount));
});

const formatAmount = (amt) => {
  return Number(amt).toLocaleString('id-ID');
};

const formatDate = (dateStr) => {
  const date = new Date(dateStr);
  return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' - ' + date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};
</script>

<template>
  <div class="bid-list-container">
    <h3 class="title font-heading mb-3">Riwayat Penawaran</h3>
    
    <div v-if="sortedBids.length === 0" class="empty-bids text-muted">
      Belum ada penawaran masuk. Jadilah yang pertama menawar!
    </div>
    
    <div v-else class="bids-scrollable">
      <div 
        v-for="(bid, index) in sortedBids" 
        :key="bid.id" 
        class="bid-item"
        :class="{ 'highest-bid': index === 0, 'outbid': index !== 0 }"
      >
        <!-- Avatar/Initials -->
        <div class="bidder-avatar" :class="{ 'gold-avatar': index === 0 }">
          #{{ index + 1 }}
        </div>

        <!-- Info -->
        <div class="bid-details">
          <div class="bidder-row">
            <span class="bidder-name">{{ bid.user?.name || 'Anonim' }}</span>
            <span v-if="index === 0" class="badge-highest font-heading">TERATAS</span>
          </div>
          <span class="bid-time">{{ formatDate(bid.created_at) }}</span>
        </div>

        <!-- Amount -->
        <div class="bid-amount font-heading">
          Rp {{ formatAmount(bid.amount) }}
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bid-list-container {
  text-align: left;
}

.mb-3 {
  margin-bottom: 12px;
}

.title {
  font-size: 18px;
  font-weight: 600;
}

.empty-bids {
  padding: 30px;
  text-align: center;
  background: rgba(255, 255, 255, 0.01);
  border: 1px dashed rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  font-size: 14px;
  color: var(--text-muted);
}

.bids-scrollable {
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 400px;
  overflow-y: auto;
  padding-right: 4px;
}

.bid-item {
  display: flex;
  align-items: center;
  padding: 12px 16px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.02);
  border: 1px solid rgba(255, 255, 255, 0.04);
  transition: all 0.3s;
}

.highest-bid {
  background: rgba(212, 175, 55, 0.06);
  border-color: rgba(212, 175, 55, 0.3);
}

.bidder-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: var(--font-heading);
  font-weight: 700;
  font-size: 14px;
  color: white;
  margin-right: 12px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  flex-shrink: 0;
}

.gold-avatar {
  background: var(--gold-gradient);
  color: #0c0d12;
  border: none;
}

.bid-details {
  display: flex;
  flex-direction: column;
  flex-grow: 1;
}

.bidder-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.bidder-name {
  font-weight: 600;
  font-size: 14px;
  color: white;
}

.badge-highest {
  background: var(--gold-gradient);
  color: #0c0d12;
  font-size: 8px;
  font-weight: 800;
  padding: 2px 6px;
  border-radius: 4px;
  letter-spacing: 0.5px;
}

.bid-time {
  font-size: 11px;
  color: var(--text-secondary);
}

.bid-amount {
  font-weight: 700;
  font-size: 15px;
  color: var(--gold-primary);
}

.highest-bid .bid-amount {
  color: var(--gold-light);
  font-size: 16px;
}

.outbid {
  opacity: 0.75;
}
</style>
