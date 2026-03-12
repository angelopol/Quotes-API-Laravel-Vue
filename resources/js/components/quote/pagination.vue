<template>
  <div>
    <div v-if="totalpages > 1">
      <button
        @click="$emit('gopage', page - 1)"
        :disabled="page <= 1"
      >
        previous
      </button>
      <button
        v-for="p in pages"
        :key="p"
        @click="$emit('gopage', p)"
        :style="p === page ? 'font-weight:bold' : ''"
      >
        {{ p }}
      </button>

      <button
        @click="$emit('gopage', page + 1)"
        :disabled="page >= totalpages"
      >
        next
      </button>
    </div>

    <p v-if="total > 0">
      showing page {{ page }} of {{ totalpages }} with {{ total }} total quotes
    </p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  page: number;
  totalpages: number;
  total: number;
}>();

defineEmits(['gopage']);

const pages = computed(() => {
  const arr: number[] = [];
  const start = Math.max(1, props.page - 2);
  const end = Math.min(props.totalpages, props.page + 2);

  for (let i = start; i <= end; i++) {
    arr.push(i);
  }

  return arr;
});
</script>