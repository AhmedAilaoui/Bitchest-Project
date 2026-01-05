import UserLayout from "@/components/user/UserLayout.vue";
import UserDashboard from "@/components/user/UserDashboard.vue";
import UserProfile from "@/components/user/UserProfile.vue";
import UserWallet from "@/components/user/UserWallet.vue";
import UserTransactions from "@/components/user/UserTransactions.vue";

export const userRoutes = [
  {
    path: "/user",
    name: "UserLayout",
    component: UserLayout,
    meta: { requiresAuth: true, role: "user" },
    children: [
      {
        path: "",
        name: "UserDashboard",
        component: UserDashboard,
        meta: { requiresAuth: true, role: "user" },
      },
      {
        path: "profile",
        name: "UserProfile",
        component: UserProfile,
        meta: { requiresAuth: true, role: "user" },
      },
      {
        path: "wallet",
        name: "UserWallet",
        component: UserWallet,
        meta: { requiresAuth: true, role: "user" },
      },
      {
        path: "transactions",
        name: "UserTransactions",
        component: UserTransactions,
        meta: { requiresAuth: true, role: "user" },
      },
      {
        path: "market",
        name: "CryptocurrencyMarket",
        component: () => import("@/components/user/CryptocurrencyMarket.vue"),
        meta: { requiresAuth: true, role: "user" },
      },
      {
        path: "crypto/:id",
        name: "CryptoDetail",
        component: () => import("@/components/user/CryptoDetail.vue"),
        meta: { requiresAuth: true, role: "user" },
      },
    ],
  },
];
