import { createApp } from 'vue';
import browser from './components/quote/browser.vue';

const app = createApp(browser);
app.mount('#quotes-app');