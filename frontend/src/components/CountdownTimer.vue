<script setup>
import { ref, onMounted, onUnmounted, watch, computed } from 'vue';

const props = defineProps({
  endsAt: {
    type: String,
    required: true
  },
  status: {
    type: String,
    default: 'active'
  },
  startTime: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['time-up']);

const timeLeft = ref({
  days: 0,
  hours: 0,
  minutes: 0,
  seconds: 0,
  totalSeconds: 0
});

const isUrgent = computed(() => {
  return props.status === 'active' && timeLeft.value.totalSeconds > 0 && timeLeft.value.totalSeconds <= 60;
});

const isEnded = computed(() => {
  return props.status === 'ended' || (props.status === 'active' && timeLeft.value.totalSeconds <= 0);
});

const isScheduled = computed(() => {
  return props.status === 'scheduled';
});

let timerInterval = null;

const calculateTime = () => {
  const now = new Date().getTime();
  let targetTime;

  if (isScheduled.value && props.startTime) {
    targetTime = new Date(props.startTime).getTime();
  } else {
    targetTime = new Date(props.endsAt).getTime();
  }

  const difference = targetTime - now;

  if (difference <= 0) {
    timeLeft.value = { days: 0, hours: 0, minutes: 0, seconds: 0, totalSeconds: 0 };
    if (timerInterval) {
      clearInterval(timerInterval);
    }
    // Only emit time-up for active auctions transitioning to ended
    if (props.status === 'active') {
      emit('time-up');
    }
    return;
  }

  const days = Math.floor(difference / (1000 * 60 * 60 * 24));
  const hours = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
  const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
  const seconds = Math.floor((difference % (1000 * 60)) / 1000);
  const totalSeconds = Math.floor(difference / 1000);

  timeLeft.value = { days, hours, minutes, seconds, totalSeconds };
};

const startTimer = () => {
  if (timerInterval) clearInterval(timerInterval);
  calculateTime();
  timerInterval = setInterval(calculateTime, 1000);
};

watch(() => [props.endsAt, props.status, props.startTime], () => {
  startTimer();
}, { deep: true });

onMounted(() => {
  startTimer();
});

onUnmounted(() => {
  if (timerInterval) {
    clearInterval(timerInterval);
  }
});
</script>

<template>
  <div 
    class="timer-container"
    :class="{ 
      'urgent': isUrgent,
      'ended': isEnded,
      'scheduled': isScheduled
    }"
  >
    <div class="timer-label">
      <span v-if="isScheduled">Mulai Dalam</span>
      <span v-else-if="isEnded">Lelang Berakhir</span>
      <span v-else>Sisa Waktu</span>
    </div>
    
    <div v-if="!isEnded" class="timer-numbers">
      <div v-if="timeLeft.days > 0" class="time-block">
        <span class="num">{{ timeLeft.days }}</span>
        <span class="lbl">hari</span>
      </div>
      <div class="time-block">
        <span class="num">{{ String(timeLeft.hours).padStart(2, '0') }}</span>
        <span class="lbl">jam</span>
      </div>
      <div class="time-block">
        <span class="num">{{ String(timeLeft.minutes).padStart(2, '0') }}</span>
        <span class="lbl">menit</span>
      </div>
      <div class="time-block">
        <span class="num">{{ String(timeLeft.seconds).padStart(2, '0') }}</span>
        <span class="lbl">detik</span>
      </div>
    </div>
    
    <div v-else class="ended-label font-heading">
      CLOSED
    </div>
  </div>
</template>

<style scoped>
.timer-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 12px 18px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  min-width: 140px;
  transition: all 0.3s;
}

.timer-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: var(--text-secondary);
  margin-bottom: 6px;
  font-family: var(--font-heading);
}

.timer-numbers {
  display: flex;
  gap: 8px;
}

.time-block {
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 36px;
}

.num {
  font-family: var(--font-heading);
  font-weight: 700;
  font-size: 18px;
  color: white;
  line-height: 1.1;
}

.lbl {
  font-size: 9px;
  color: var(--text-muted);
  text-transform: uppercase;
  margin-top: 2px;
}

.ended {
  border-color: rgba(239, 68, 68, 0.2);
  background: rgba(239, 68, 68, 0.05);
}

.ended-label {
  font-size: 20px;
  font-weight: 800;
  color: var(--accent-red);
  letter-spacing: 2px;
}

.scheduled {
  border-color: rgba(59, 130, 246, 0.2);
  background: rgba(59, 130, 246, 0.05);
}

.scheduled .num {
  color: var(--accent-blue);
}

/* Urgent animations defined globally in style.css */
.timer-container.urgent {
  background: rgba(239, 68, 68, 0.1);
}
.timer-container.urgent .num {
  color: var(--accent-red);
  text-shadow: 0 0 10px rgba(239, 68, 68, 0.5);
}
</style>
