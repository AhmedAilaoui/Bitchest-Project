// Admin Router Configuration
export const adminRoutes = [
  {
    path: "/admin",
    component: () => import("@/views/admin/AdminLayout.vue"),
    meta: { requiresAuth: true, role: "admin" },
    children: [
      {
        path: "",
        name: "AdminDashboard",
        component: () => import("@/views/admin/AdminDashboard.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
      {
        path: "clients",
        name: "ClientManagement",
        component: () => import("@/components/admin/ClientManagement.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
      {
        path: "users",
        name: "UserManagement",
        component: () => import("@/views/admin/UserManagement.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
      {
        path: "cryptocurrencies",
        name: "CryptocurrencyManagement",
        component: () => import("@/views/admin/CryptocurrencyManagement.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
      {
        path: "cryptos/:id",
        name: "AdminCryptoDetail",
        component: () => import("@/views/admin/AdminCryptoDetail.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
      {
        path: "profile",
        name: "AdminProfile",
        component: () => import("@/views/admin/AdminProfile.vue"),
        meta: { requiresAuth: true, role: "admin" },
      },
    ],
  },
];
