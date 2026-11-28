<script setup>
import { ref, onMounted } from 'vue';
import api from '../api';

defineProps({
  items: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['adjusted']);

const adjustments = ref([]);
const loading = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const form = ref({
  item_id: '',
  reference_code: '',
  type: 'out',
  quantity: 1,
  reason: '',
  notes: '',
});

const fetchAdjustments = async () => {
  try {
    const res = await api.get('/stock-adjustments');
    adjustments.value = res.data.data || [];
  } catch (err) {
    console.error('Gagal memuat riwayat penyesuaian stok:', err);
  }
};

const submitAdjustment = async () => {
  errorMessage.value = '';
  successMessage.value = '';
  loading.value = true;

  try {
    const res = await api.post('/stock-adjustments', form.value);
    successMessage.value = res.data.message || 'Penyesuaian stok berhasil dicatat.';

    form.value = {
      item_id: '',
      reference_code: '',
      type: 'out',
      quantity: 1,
      reason: '',
      notes: '',
    };

    await fetchAdjustments();
    emit('adjusted');
  } catch (err) {
    const errors = err.response?.data?.errors;
    if (errors) {
      const firstField = Object.keys(errors)[0];
      errorMessage.value = errors[firstField][0];
    } else {
      errorMessage.value = err.response?.data?.message || 'Gagal mencatat penyesuaian stok.';
    }
  } finally {
    loading.value = false;
  }
};

onMounted(fetchAdjustments);
</script>

<template>
  <div style="background: #f8f9fa; padding: 15px; border: 1px solid #ddd; border-radius: 6px; margin-top: 30px;">
    <h3 style="margin-top: 0;">Penyesuaian Stok (Stock Adjustment)</h3>
    <p style="font-size: 13px; color: #555; margin-top: -8px;">
      Catat penambahan atau pengurangan stok barang beserta kode referensi dan alasan.
    </p>

    <p v-if="errorMessage" style="color: #dc3545; background: #f8d7da; padding: 8px 12px; border-radius: 4px; font-weight: bold;">
      {{ errorMessage }}
    </p>
    <p v-if="successMessage" style="color: #155724; background: #d4edda; padding: 8px 12px; border-radius: 4px; font-weight: bold;">
      {{ successMessage }}
    </p>

    <form @submit.prevent="submitAdjustment" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
      <select v-model="form.item_id" required style="padding: 8px; flex: 2; min-width: 180px;">
        <option disabled value="">-- Pilih Barang --</option>
        <option v-for="item in items" :key="item.id" :value="item.id">
          {{ item.name }} (Stok: {{ item.quantity }})
        </option>
      </select>

      <input
        v-model="form.reference_code"
        placeholder="Kode Ref (mis. ADJ-2026-001)"
        required
        style="padding: 8px; flex: 1; min-width: 150px;"
      />

      <select v-model="form.type" required style="padding: 8px; flex: 1; min-width: 130px;">
        <option value="in">Stok Masuk (+)</option>
        <option value="out">Stok Keluar (-)</option>
      </select>

      <input
        v-model.number="form.quantity"
        type="number"
        min="1"
        placeholder="Jumlah"
        required
        style="padding: 8px; width: 90px;"
      />

      <input
        v-model="form.reason"
        placeholder="Alasan (mis. Barang Rusak / Opname)"
        required
        style="padding: 8px; flex: 2; min-width: 180px;"
      />

      <input
        v-model="form.notes"
        placeholder="Catatan (wajib >= 15 karakter jika rusak/hilang >= 10)"
        style="padding: 8px; flex: 3; min-width: 240px;"
      />

      <button
        type="submit"
        :disabled="loading"
        style="padding: 8px 16px; background: #1e3a5f; color: white; border: none; border-radius: 4px; cursor: pointer;"
      >
        {{ loading ? 'Menyimpan...' : 'Catat Penyesuaian' }}
      </button>
    </form>

    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse; text-align: left; background: white;">
      <thead>
        <tr style="background: #1e3a5f; color: white;">
          <th>Kode Ref</th>
          <th>Nama Barang</th>
          <th>Tipe</th>
          <th>Jumlah</th>
          <th>Alasan</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="adj in adjustments" :key="adj.id">
          <td><strong>{{ adj.reference_code }}</strong></td>
          <td>{{ adj.item?.name || '-' }}</td>
          <td>
            <span :style="{ color: adj.type === 'in' ? '#28a745' : '#dc3545', fontWeight: 'bold' }">
              {{ adj.type === 'in' ? 'Masuk (+)' : 'Keluar (-)' }}
            </span>
          </td>
          <td>{{ adj.quantity }}</td>
          <td>{{ adj.reason }}</td>
          <td>{{ adj.notes || '-' }}</td>
        </tr>
        <tr v-if="adjustments.length === 0">
          <td colspan="6" style="text-align: center; color: #777;">Belum ada riwayat penyesuaian stok.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>