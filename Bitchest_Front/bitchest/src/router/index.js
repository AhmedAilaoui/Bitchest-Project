import { createRouter, createWebHistory } from "vue-router";
import { adminRoutes } from "./admin";
import { userRoutes } from "./user";
import LandingPage from "@/components/LandingPage.vue";
import NotFound from "@/views/NotFound.vue";
import Forbidden from "@/views/Forbidden.vue";
import authService from "@/services/authService";

const routes = [
  {
    path: "/",
    name: "Landing",
    component: LandingPage,
  },
  ...adminRoutes,
  ...userRoutes,
  // Route 403 - Accès interdit
  {
    path: "/403",
    name: "Forbidden",
    component: Forbidden,
  },
  // Route 404 - Page non trouvée (catch-all)
  {
    path: "/:pathMatch(.*)*",
    name: "NotFound",
    component: NotFound,
  },
];

const router = createRouter({
  history: createWebHistory(process.env.BASE_URL),
  routes,
});

// Route guards
router.beforeEach((to, from, next) => {
  // Check authentication and authorization
  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth);
  const requiredRole = to.meta?.role;

  // Use real authentication
  const isAuthenticated = authService.isAuthenticated();
  const userRole = authService.getCurrentUser()?.role;

  // Ne pas bloquer les routes 403 et 404
  if (to.name === "Forbidden" || to.name === "NotFound") {
    next();
    return;
  }

  if (requiresAuth) {
    if (!isAuthenticated) {
      // Utilisateur non authentifié - rediriger vers la page d'accueil
      next("/");
    } else if (requiredRole && userRole !== requiredRole) {
      // Utilisateur authentifié mais sans les permissions nécessaires - HTTP 403
      // Rediriger vers la page 403 au lieu de la page d'accueil
      next("/403");
    } else {
      next();
    }
  } else {
    next();
  }
});

export default router;
