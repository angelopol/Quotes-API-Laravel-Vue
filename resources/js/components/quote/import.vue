<template>
  <section>
    <h2>import quotes</h2>
    <div>
      <input
        v-model="importcount"
        type="number"
        min="1"
        max="100"
        placeholder="how many"
      />
      <button @click="doimport" :disabled="importing">
        {{ importing ? 'importing' : 'import' }}
      </button>
    </div>
    <p v-if="importmsg">{{ importmsg }}</p>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue';

const emit = defineEmits(['imported']);

const importcount = ref(30);
const importing = ref(false);
const importmsg = ref('');

function csrftoken() {
  const m = document.querySelector('meta[name="csrf-token"]');
  return m ? (m as HTMLMetaElement).content : '';
}

async function doimport() {
  importing.value = true;
  importmsg.value = '';

  try {
    const res = await fetch('/api/quotes/import', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrftoken(),
      },
      body: JSON.stringify({ count: importcount.value }),
    });

    if (res.status === 429) {
      const d = await res.json();
      importmsg.value = `rate limit exceeded try again in ${d.retry_after} seconds`;
      return;
    }

    const d = await res.json();
    importmsg.value = d.message;

    emit('imported');
  } catch (e) {
    importmsg.value = 'failed to import quotes';
    console.error('import error', e);
  } finally {
    importing.value = false;
  }
}
</script>