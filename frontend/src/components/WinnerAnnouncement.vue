<script setup>
import { computed } from 'vue';

const props = defineProps({
  winner: {
    type: Object,
    default: null
  },
  price: {
    type: [Number, String],
    required: true
  }
});

const formattedPrice = computed(() => {
  return Number(props.price).toLocaleString('id-ID');
});
</script>

<template>
  <div class="winner-announcement glass-panel">

    <div v-if="winner" class="announcement-content">

      <div class="status-label">
        HASIL LELANG
      </div>

      <h2 class="title">
        Lelang Selesai
      </h2>

      <div class="result-grid">

        <div class="result-item">
          <span class="label">Pemenang</span>
          <span class="value">
            {{ winner.name }}
          </span>
        </div>

        <div class="result-item">
          <span class="label">Penawaran Tertinggi</span>
          <span class="value amount">
            Rp {{ formattedPrice }}
          </span>
        </div>

      </div>

    </div>

    <div v-else class="announcement-content">

      <div class="status-label">
        HASIL LELANG
      </div>

      <h2 class="title">
        Lelang Ditutup
      </h2>

      <p class="empty-message">
        Tidak ada penawaran yang diterima selama periode lelang.
      </p>

    </div>

  </div>
</template>

<style scoped>
.winner-announcement {
  border: 1px solid rgba(255,255,255,0.08);

  padding: 32px;

  width: 100%;
}

/* ==========================
   HEADER
========================== */

.status-label {
  font-size: 11px;

  letter-spacing: 2px;

  text-transform: uppercase;

  color: #9ca3af;

  margin-bottom: 10px;
}

.title {
  font-size: 28px;
  font-weight: 600;

  margin-bottom: 28px;

  color: white;
}

/* ==========================
   RESULT GRID
========================== */

.result-grid {
  display: grid;

  grid-template-columns: repeat(2, 1fr);

  gap: 24px;
}

.result-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.label {
  font-size: 12px;

  text-transform: uppercase;

  letter-spacing: 1px;

  color: #9ca3af;
}

.value {
  font-size: 20px;
  font-weight: 600;

  color: white;
}

.amount {
  color: #d4af37;
}

/* ==========================
   NO WINNER
========================== */

.empty-message {
  color: #9ca3af;

  font-size: 15px;

  line-height: 1.7;
}

/* ==========================
   MOBILE
========================== */

@media (max-width: 768px) {
  .winner-announcement {
    padding: 24px;
  }

  .result-grid {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .title {
    font-size: 24px;
  }

  .value {
    font-size: 18px;
  }
}
</style>