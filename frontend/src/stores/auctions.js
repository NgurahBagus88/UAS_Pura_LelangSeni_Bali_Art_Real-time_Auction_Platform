import { defineStore } from 'pinia';
import axios from 'axios';

export const useAuctionsStore = defineStore('auctions', {
    state: () => ({
        auctions: [],
        currentAuction: null,
        myAuctions: [],
        loading: false,
        error: null,
    }),
    actions: {
        /**
         * Fetch public auctions by status (active by default).
         */
        async fetchAuctions(status = 'active') {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.get('/auctions', { params: { status } });
                this.auctions = response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal memuat daftar lelang.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Fetch specific auction detail, including image gallery and bid history.
         */
        async fetchAuction(id) {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.get(`/auctions/${id}`);
                this.currentAuction = response.data;
                return response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal memuat detail lelang.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Create a new auction listing (multipart/form-data for image uploads).
         */
        async createAuction(formData) {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.post('/auctions', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                return response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal membuat lelang baru.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Update an existing scheduled auction.
         * Note: We use a POST request with `_method: 'PUT'` parameter in the formData 
         * because PHP/Laravel cannot natively parse multipart/form-data on PUT requests.
         */
        async updateAuction(id, formData) {
            this.loading = true;
            this.error = null;
            try {
                // If formData is an instance of FormData, append _method = PUT
                let payload = formData;
                let config = {};
                
                if (formData instanceof FormData) {
                    formData.append('_method', 'PUT');
                    payload = formData;
                    config = { headers: { 'Content-Type': 'multipart/form-data' } };
                    
                    const response = await axios.post(`/auctions/${id}`, payload, config);
                    return response.data;
                } else {
                    const response = await axios.put(`/auctions/${id}`, payload);
                    return response.data;
                }
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal memperbarui lelang.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Delete a scheduled auction.
         */
        async deleteAuction(id) {
            this.loading = true;
            this.error = null;
            try {
                await axios.delete(`/auctions/${id}`);
                this.myAuctions = this.myAuctions.filter(a => a.id !== id);
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal menghapus lelang.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Fetch current logged-in user's auctions.
         */
        async fetchMyAuctions() {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.get('/my-auctions');
                this.myAuctions = response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal memuat lelang Anda.';
                throw err;
            } finally {
                this.loading = false;
            }
        },

        /**
         * Place a bid on a specific active auction.
         */
        async placeBid(auctionId, amount) {
            this.error = null;
            try {
                const response = await axios.post(`/auctions/${auctionId}/bids`, { amount });
                // If we are currently viewing this auction detail, update local state
                if (this.currentAuction && this.currentAuction.id == auctionId) {
                    this.currentAuction.current_price = response.data.auction.current_price;
                    this.currentAuction.end_time = response.data.auction.end_time;
                    this.currentAuction.bids_count = response.data.auction.bids_count;
                    // Push the new bid at the top of the local bids list
                    this.currentAuction.bids.unshift(response.data.bid);
                }
                return response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal mengajukan penawaran.';
                throw err;
            }
        },

        /**
         * Buy Now: Purchase immediately and end the auction.
         */
        async buyNow(auctionId) {
            this.loading = true;
            this.error = null;
            try {
                const response = await axios.post(`/auctions/${auctionId}/buy-now`);
                if (this.currentAuction && this.currentAuction.id == auctionId) {
                    this.currentAuction.status = 'ended';
                    this.currentAuction.winner = response.data.auction.winner;
                    this.currentAuction.current_price = response.data.auction.current_price;
                }
                return response.data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Gagal melakukan pembelian langsung.';
                throw err;
            } finally {
                this.loading = false;
            }
        }
    }
});
