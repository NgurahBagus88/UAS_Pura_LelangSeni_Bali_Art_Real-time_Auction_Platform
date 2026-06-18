import { defineStore } from 'pinia';

export const useNotificationsStore = defineStore('notifications', {
    state: () => ({
        notifications: [],
    }),
    actions: {
        /**
         * Add a new outbid notification toast.
         * The toast is automatically dismissed after 5 seconds.
         */
        addNotification(data) {
            const id = Date.now() + Math.random().toString(36).substr(2, 9);
            const notification = {
                id,
                auction_id: data.auction_id,
                title: data.auction_title,
                amount: data.new_highest_bid,
                message: `Tawaran Anda pada "${data.auction_title}" telah terlampaui! Harga tertinggi baru: Rp ${Number(data.new_highest_bid).toLocaleString('id-ID')}`,
                created_at: new Date(),
            };

            this.notifications.push(notification);

            // Auto dismiss toast after 5 seconds
            setTimeout(() => {
                this.removeNotification(id);
            }, 6000);
        },

        /**
         * Manually dismiss a notification toast.
         */
        removeNotification(id) {
            this.notifications = this.notifications.filter(n => n.id !== id);
        }
    }
});
