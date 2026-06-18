<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuctionsStore } from '../stores/auctions';

const router = useRouter();
const route = useRoute();
const auctionsStore = useAuctionsStore();

const auctionId = route.params.id;

const form = reactive({
  title: '',
  description: '',
  starting_price: null,
  bid_increment: null,
  buy_now_price: null,
  start_time: '',
  end_time: ''
});

const selectedFiles = ref([]);
const filePreviews = ref([]);
const validationErrors = ref('');
const submitLoading = ref(false);

const loadAuctionDetails = async () => {
  try {
    const auction = await auctionsStore.fetchAuction(auctionId);
    
    // Check if status is scheduled
    if (auction.status !== 'scheduled') {
      alert('Hanya lelang dengan status Dijadwalkan (scheduled) yang dapat diedit.');
      router.push({ name: 'my-auctions' });
      return;
    }

    form.title = auction.title;
    form.description = auction.description;
    form.starting_price = Number(auction.starting_price);
    form.bid_increment = Number(auction.bid_increment);
    form.buy_now_price = auction.buy_now_price ? Number(auction.buy_now_price) : null;
    
    const pad = (n) => String(n).padStart(2, '0');
    
    const toLocalISOString = (dateStr) => {
      const d = new Date(dateStr);
      return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    };

    form.start_time = toLocalISOString(auction.start_time);
    form.end_time = toLocalISOString(auction.end_time);

    // Initial previews from existing images
    if (auction.images) {
      filePreviews.value = auction.images.map(img => img.path);
    }
  } catch (err) {
    console.error('Error fetching auction:', err);
    router.push({ name: 'my-auctions' });
  }
};

onMounted(() => {
  loadAuctionDetails();
});

const handleFileChange = (e) => {
  const files = Array.from(e.target.files);
  selectedFiles.value = files;
  
  // Overwrite previews with new uploads
  filePreviews.value = [];
  files.forEach(file => {
    const reader = new FileReader();
    reader.onload = (event) => {
      filePreviews.value.push(event.target.result);
    };
    reader.readAsDataURL(file);
  });
};

const handleUpdateAuction = async () => {
  validationErrors.value = '';
  submitLoading.value = true;

  // Construct FormData
  const formData = new FormData();
  formData.append('title', form.title);
  formData.append('description', form.description);
  formData.append('starting_price', form.starting_price);
  formData.append('bid_increment', form.bid_increment);
  
  if (form.buy_now_price) {
    formData.append('buy_now_price', form.buy_now_price);
  } else {
    formData.append('buy_now_price', '');
  }
  
  const formatDate = (isoString) => {
    const d = new Date(isoString);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:00`;
  };

  formData.append('start_time', formatDate(form.start_time));
  formData.append('end_time', formatDate(form.end_time));

  if (selectedFiles.value.length > 0) {
    selectedFiles.value.forEach(file => {
      formData.append('images[]', file);
    });
  }

  try {
    await auctionsStore.updateAuction(auctionId, formData);
    router.push({ name: 'my-auctions' });
  } catch (err) {
    validationErrors.value = auctionsStore.error || 'Terjadi kesalahan saat memperbarui lelang.';
  } finally {
    submitLoading.value = false;
  }
};
</script>

<template>
  <div class="form-page-container">
    <div class="form-wrapper glass-panel">
      <h2 class="title font-heading mb-1">Edit Lelang Karya Seni</h2>
      <p class="subtitle text-secondary mb-5">Hanya lelang berstatus dijadwalkan (belum dimulai) yang dapat diubah.</p>

      <form @submit.prevent="handleUpdateAuction">
        <!-- Validation Error Message -->
        <div v-if="validationErrors" class="alert-error mb-4">
          {{ validationErrors }}
        </div>

        <div class="form-grid">
          <!-- Left side fields -->
          <div class="grid-left">
            <div class="form-group">
              <label class="form-label">Nama/Judul Karya Seni</label>
              <input 
                v-model="form.title" 
                type="text" 
                class="form-input" 
                required 
                :disabled="submitLoading"
              />
            </div>

            <div class="form-group">
              <label class="form-label">Deskripsi Lengkap</label>
              <textarea 
                v-model="form.description" 
                class="form-input text-area" 
                rows="6"
                required
                :disabled="submitLoading"
              ></textarea>
            </div>
          </div>

          <!-- Right side fields -->
          <div class="grid-right">
            <div class="form-row-2">
              <div class="form-group">
                <label class="form-label">Harga Awal (Rp)</label>
                <input 
                  v-model.number="form.starting_price" 
                  type="number" 
                  class="form-input" 
                  required 
                  :disabled="submitLoading"
                />
              </div>

              <div class="form-group">
                <label class="form-label">Kenaikan Bid Minimum (Rp)</label>
                <input 
                  v-model.number="form.bid_increment" 
                  type="number" 
                  class="form-input" 
                  required 
                  :disabled="submitLoading"
                />
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Harga Beli Sekarang (Rp) - <em>Opsional</em></label>
              <input 
                v-model.number="form.buy_now_price" 
                type="number" 
                class="form-input" 
                placeholder="Kosongkan jika tidak ada" 
                :disabled="submitLoading"
              />
            </div>

            <div class="form-row-2">
              <div class="form-group">
                <label class="form-label">Waktu Mulai</label>
                <input 
                  v-model="form.start_time" 
                  type="datetime-local" 
                  class="form-input" 
                  required 
                  :disabled="submitLoading"
                />
              </div>

              <div class="form-group">
                <label class="form-label">Waktu Berakhir</label>
                <input 
                  v-model="form.end_time" 
                  type="datetime-local" 
                  class="form-input" 
                  required 
                  :disabled="submitLoading"
                />
              </div>
            </div>

            <!-- Upload photos -->
            <div class="form-group">
              <label class="form-label">Ganti Foto Karya Seni (Multi-upload)</label>
              <input 
                type="file" 
                multiple
                accept="image/*"
                class="form-input file-input-field" 
                @change="handleFileChange"
                :disabled="submitLoading"
              />
              <span class="file-hint">Biarkan kosong jika tidak ingin mengubah foto.</span>
              
              <!-- Previews -->
              <div v-if="filePreviews.length > 0" class="previews-container mt-3">
                <div v-for="(src, idx) in filePreviews" :key="idx" class="preview-item">
                  <img :src="src" class="preview-img" />
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="divider mb-4 mt-3"></div>

        <div class="footer-actions">
          <router-link :to="{ name: 'my-auctions' }" class="btn btn-secondary">
            Batal
          </router-link>
          <button 
            type="submit" 
            class="btn btn-primary" 
            :disabled="submitLoading"
          >
            <span v-if="submitLoading">Menyimpan Perubahan...</span>
            <span v-else>Simpan Perubahan</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.form-page-container {
  padding: 40px 24px;
  max-width: 1000px;
  margin: 0 auto;
}

.form-wrapper {
  padding: 40px;
  text-align: left;
}

.title {
  font-size: 26px;
  font-weight: 700;
  color: white;
}

.subtitle {
  font-size: 14px;
}

.mb-1 { margin-bottom: 4px; }
.mb-4 { margin-bottom: 24px; }
.mb-5 { margin-bottom: 32px; }
.mt-3 { margin-top: 16px; }

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 32px;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

.text-area {
  font-family: var(--font-sans);
  resize: vertical;
}

.form-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.file-input-field {
  padding: 8px 12px;
  background: rgba(255, 255, 255, 0.02);
}

.file-hint {
  display: block;
  font-size: 11px;
  color: var(--text-muted);
  margin-top: 4px;
}

.previews-container {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.preview-item {
  position: relative;
  width: 70px;
  height: 55px;
  border-radius: 6px;
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.preview-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.08);
}

.footer-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.alert-error {
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #fca5a5;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 13px;
}
</style>
