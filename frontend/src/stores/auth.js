import { defineStore } from 'pinia';
import axios from 'axios';
import { initEcho } from '../echo';

// Set default API URL for Axios
axios.defaults.baseURL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        token: localStorage.getItem('token') || null,
        loading: false,
        error: null,
    }),
    getters: {
        isAuthenticated: (state) => !!state.token,
    },
    actions: {
        /**
         * Initialize store state, config Axios headers, and connect to Echo.
         */
        async initialize() {
            if (this.token) {
                axios.defaults.headers.common['Authorization'] = `Bearer ${this.token}`;
                initEcho(this.token);
                try {
                    await this.fetchUser();
                } catch (err) {
                    this.clearAuth();
                }
            } else {
                initEcho(null);
            }
        },

        /**
         * Login action.
         */
        async login(credentials) {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.post('/login', credentials);
                const { access_token, user } = response.data;
                this.setAuth(access_token, user);
                return user;
            } catch (err) {
                this.error = err.response?.data?.message || 'Login gagal. Cek kembali email dan password.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Register action.
         */
        async register(data) {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.post('/register', data);
                const { access_token, user } = response.data;
                this.setAuth(access_token, user);
                return user;
            } catch (err) {
                this.error = err.response?.data?.message || 'Registrasi gagal. Periksa kembali input Anda.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Logout action.
         */
        async logout() {
            this.loading = true;
            try {
                await axios.post('/logout');
            } catch (err) {
                console.error('Logout error on server:', err);
            } finally {
                this.clearAuth();
                this.loading = false;
            }
        },

        /**
         * Fetch current logged in user details.
         */
        async fetchUser() {
            try {
                const response = await axios.get('/user');
                this.user = response.data;
            } catch (err) {
                this.clearAuth();
                throw err;
            }
        },

        /**
         * Apply authentication data to client and local persistence.
         */
        setAuth(token, user) {
            this.token = token;
            this.user = user;
            localStorage.setItem('token', token);
            axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            initEcho(token);
        },

        /**
         * Clear authentication data from client and local persistence.
         */
        clearAuth() {
            this.token = null;
            this.user = null;
            localStorage.removeItem('token');
            delete axios.defaults.headers.common['Authorization'];
            initEcho(null);
        }
    }
});
