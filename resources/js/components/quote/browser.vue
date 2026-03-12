<template>
  <div>
    <header>
      <h1>quotes browser</h1>
      <p>browse and search quotes from dummyjson</p>
    </header>
    <main>
      <search />
      <importc @imported="load" />

      <section>
        <div>
          <h2>all quotes</h2>
          <button @click="load" :disabled="loading">
            {{ loading ? 'loading' : 'refresh' }}
          </button>
        </div>

        <list :quotes="quotes" :loading="loading" />
        <pagination 
          :page="page" 
          :totalpages="totalpages" 
          :total="total" 
          @gopage="gopage" 
        />
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import search from './search.vue';
import importc from './import.vue';
import list from './list.vue';
import pagination from './pagination.vue';

interface Quote {
  id: number; quote: string; author: string;
}

const quotes = ref<Quote[]>([]);
const page = ref(1);
const totalpages = ref(1);
const total = ref(0);
const perpage = 15;
const loading = ref(false);

async function load() {
  loading.value = true;

  try {
    const res = await fetch(`/api/quotes?page=${page.value}&per_page=${perpage}`);
    if (res.status === 429) {
      const d = await res.json();
      alert(`rate limit exceeded try again in ${d.retry_after} seconds`);
      return;
    }
    const d = await res.json();

    quotes.value = d.data;
    page.value = d.current_page;
    totalpages.value = d.total_pages;
    total.value = d.total;
  } catch (e) {
    console.error('failed to fetch quotes', e);
  } finally {
    loading.value = false;
  }
}

function gopage(p: number) {
  if (p < 1 || p > totalpages.value) return;
  page.value = p;
  load();
}

onMounted(() => {
  load();
});
</script>