<template>
  <div>
    <div v-if="loading">
      <p>loading quotes</p>
    </div>

    <div v-else-if="quotes.length === 0">
      <p>no quotes yet import some quotes first</p>
    </div>

    <div v-else>
      <div v-for="q in quotes" :key="q.id">
        <blockquote>"{{ q.quote }}"</blockquote>
        <p>by {{ q.author }} id {{ q.id }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
interface Quote {
  id: number; quote: string; author: string;
}

defineProps<{
  quotes: Quote[];
  loading: boolean;
}>();
</script>