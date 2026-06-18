import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import Login from '../pages/Login.vue';
import Register from '../pages/Register.vue';
import AuctionList from '../pages/AuctionList.vue';
import AuctionDetail from '../pages/AuctionDetail.vue';
import MyAuctions from '../pages/MyAuctions.vue';
import AuctionCreate from '../pages/AuctionCreate.vue';
import AuctionEdit from '../pages/AuctionEdit.vue';

const routes = [
    { 
        path: '/', 
        redirect: '/auctions' 
    },
    { 
        path: '/login', 
        component: Login, 
        name: 'login', 
        meta: { guestOnly: true } 
    },
    { 
        path: '/register', 
        component: Register, 
        name: 'register', 
        meta: { guestOnly: true } 
    },
    { 
        path: '/auctions', 
        component: AuctionList, 
        name: 'auctions' 
    },
    { 
        path: '/auctions/create', 
        component: AuctionCreate, 
        name: 'auction-create', 
        meta: { requiresAuth: true } 
    },
    { 
        path: '/auctions/:id', 
        component: AuctionDetail, 
        name: 'auction-detail' 
    },
    { 
        path: '/auctions/:id/edit', 
        component: AuctionEdit, 
        name: 'auction-edit', 
        meta: { requiresAuth: true } 
    },
    { 
        path: '/my-auctions', 
        component: MyAuctions, 
        name: 'my-auctions', 
        meta: { requiresAuth: true } 
    },
    { 
        path: '/:pathMatch(.*)*', 
        redirect: '/auctions' 
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to, from, next) => {
    const authStore = useAuthStore();
    
    // Initialize the token and fetch user on first page load or router navigation
    if (authStore.token && !authStore.user) {
        try {
            await authStore.initialize();
        } catch (e) {
            console.error('Failed to initialize auth session:', e);
        }
    }

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next({ name: 'login' });
    } else if (to.meta.guestOnly && authStore.isAuthenticated) {
        next({ name: 'auctions' });
    } else {
        next();
    }
});

export default router;
// 
