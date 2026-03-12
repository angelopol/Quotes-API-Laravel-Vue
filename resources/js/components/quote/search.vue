<template>
  <section>
    <h2>find quote by id</h2>
    <div>
      <input
        v-model="searchid"
        type="number"
        min="1"
        placeholder="enter a quote id"
        @keyup.enter="search"
      />
      <button @click="search" :disabled="searching">
        {{ searching ? 'searching' : 'search' }}
      </button>
    </div>

    <div v-if="found">
      <blockquote>
        "{{ found.quote }}"
      </blockquote>
      <p>— {{ found.author }} (#{{ found.id }})</p>
    </div>

    <div v-if="searcherr">
      <p>{{ searcherr }}</p>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue';

interface Quote {
  id: number; quote: string; author: string;
}

const searchid = ref<number | null>(null);
const found = ref<Quote | null>(null);
const searcherr = ref('');
const searching = ref(false);

async function search() {
  if (!searchid.value || searchid.value < 1) {
    searcherr.value = 'enter valid id';
    return;
  }

  searching.value = true;
  found.value = null;
  searcherr.value = '';

  try {
    const res = await fetch(`/api/quotes/${searchid.value}`);

    if (res.status === 429) {
      const d = await res.json();
      searcherr.value = `rate limit exceeded try again in ${d.retry_after} seconds`;
      return;
    }

    if (res.status === 404) {
      searcherr.value = `quote ${searchid.value} not found`;
      return;
    }

    const d = await res.json();
    found.value = d.data;
  } catch (e) {
    searcherr.value = 'search failed';
    console.error('search error', e);
  } finally {
    searching.value = false;
  }
}
</script>