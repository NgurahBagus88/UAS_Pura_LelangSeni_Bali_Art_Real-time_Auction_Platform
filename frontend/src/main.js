import { createApp } from 'vue';
import { createPinia } from 'pinia';
import router from './router';
import './style.css';
import App from './App.vue';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

// Initialize authentication from local storage before mounting the application
import { useAuthStore } from './stores/auth';
const authStore = useAuthStore();

authStore.initialize().finally(() => {
    app.mount('#app');
});
