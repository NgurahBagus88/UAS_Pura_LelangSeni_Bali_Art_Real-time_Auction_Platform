<script setup>
import { computed } from 'vue';
import CountdownTimer from './CountdownTimer.vue';

const props = defineProps({
  auction: {
    type: Object,
    required: true
  },
  showOwnerBadge: {
    type: Boolean,
    default: true
  },
  currentUserId: {
    type: [Number, String],
    default: null
  }
});

const formattedPrice = computed(() => {
  return Number(props.auction.current_price).toLocaleString('id-ID');
});

const isOwner = computed(() => {
  return props.currentUserId && props.auction.user_id === props.currentUserId;
});

const statusText = computed(() => {
  switch (props.auction.status) {
    case 'scheduled': return 'Dijadwalkan';
    case 'active': return 'Berlangsung';
    case 'ended': return 'Selesai';
    default: return props.auction.status;
  }
});

const firstImage = computed(() => {
  if (props.auction.images && props.auction.images.length > 0) {
    return import.meta.env.VITE_URL + props.auction.images[0].path;
  }
  return 'https://placehold.co/600x400/222/d4af37?text=Bali+Art+Auction';
});
</script>

<template>
  <div class="auction-card">
    
    <!-- IMAGE -->
    <div class="card-image-wrapper">
      <img
        :src="firstImage"
        :alt="auction.title"
        class="card-image"
      />

      <div class="status-badge" :class="auction.status">
        {{ statusText }}
      </div>

      <div
        v-if="isOwner && showOwnerBadge"
        class="owner-badge"
      >
        Milik Saya
      </div>
    </div>

    <!-- CONTENT -->
    <div class="card-content">

      <div class="card-meta">
        <span>{{ auction.user?.name || 'Seniman Bali' }}</span>
      </div>

      <h3
        class="card-title"
        :title="auction.title"
      >
        {{ auction.title }}
      </h3>

      <div class="price-section">
        <span class="price-label">
          Harga Saat Ini
        </span>

        <span class="price-value">
          Rp {{ formattedPrice }}
        </span>
      </div>

      <div class="auction-info">
        <span>{{ auction.bids_count ?? 0 }} Penawaran</span>
      </div>

      <div class="footer-area">

        <CountdownTimer
          :ends-at="auction.end_time"
          :status="auction.status"
          :start-time="auction.start_time"
        />

        <router-link
          :to="{ name: 'auction-detail', params: { id: auction.id } }"
          class="detail-link"
        >
          Lihat Detail →
        </router-link>

      </div>

    </div>

  </div>
</template>

<style scoped>
.auction-card {
  background: #16181d;
  border: 1px solid rgba(255,255,255,0.08);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  height: 100%;
  transition: all 0.25s ease;
}

.auction-card:hover {
  transform: translateY(-4px);
  border-color: rgba(255,255,255,0.18);
}

/* ==========================
   IMAGE
========================== */

.card-image-wrapper {
  position: relative;
  height: 260px;
  overflow: hidden;
  background: #111;
}

.card-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .5s ease;
}

.auction-card:hover .card-image {
  transform: scale(1.03);
}

/* ==========================
   BADGES
========================== */

.status-badge {
  position: absolute;
  top: 14px;
  left: 14px;

  background: rgba(0,0,0,0.72);
  color: white;

  font-size: 11px;
  font-weight: 600;

  padding: 6px 10px;
  letter-spacing: .4px;
}

.status-badge.active {
  background: #0f7a43;
}

.status-badge.scheduled {
  background: #1d4ed8;
}

.status-badge.ended {
  background: #991b1b;
}

.owner-badge {
  position: absolute;
  top: 14px;
  right: 14px;

  background: #d4af37;
  color: #111;

  font-size: 11px;
  font-weight: 700;

  padding: 6px 10px;
}

/* ==========================
   CONTENT
========================== */

.card-content {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 18px;
}

.card-meta {
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 10px;
  letter-spacing: .3px;
}

.card-title {
  font-size: 20px;
  font-weight: 600;
  line-height: 1.35;

  margin-bottom: 18px;

  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;

  overflow: hidden;
}

.price-section {
  display: flex;
  flex-direction: column;
  margin-bottom: 12px;
}

.price-label {
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.price-value {
  font-size: 24px;
  font-weight: 700;
  color: #d4af37;
}

.auction-info {
  font-size: 13px;
  color: #c0c0c0;
  margin-bottom: 20px;
}

/* ==========================
   FOOTER
========================== */

.footer-area {
  margin-top: auto;

  border-top: 1px solid rgba(255,255,255,0.08);

  padding-top: 16px;

  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.detail-link {
  text-decoration: none;

  color: #d4af37;
  font-size: 14px;
  font-weight: 600;

  transition: .2s;
}

.detail-link:hover {
  opacity: .8;
}

/* ==========================
   RESPONSIVE
========================== */

@media (max-width: 768px) {
  .card-image-wrapper {
    height: 220px;
  }

  .card-title {
    font-size: 18px;
  }

  .price-value {
    font-size: 20px;
  }

  .footer-area {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
