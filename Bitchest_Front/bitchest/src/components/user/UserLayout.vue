<template>
  <div class="user-layout">
    <!-- Navigation Header -->
    <header class="user-header">
      <div class="header-content">
        <div class="logo">
          <img
            src="@/assets/img/bitchest_logo.png"
            alt="BitChest Logo"
            class="logo-image"
          />
        </div>
        <nav class="navbar">
          <router-link to="/user" class="nav-link">
            <span class="icon">📊</span> Dashboard
          </router-link>
          <router-link to="/user/wallet" class="nav-link">
            <span class="icon">💰</span> Portefeuille
          </router-link>
          <router-link to="/user/market" class="nav-link">
            <span class="icon">🪙</span> Market
          </router-link>
          <router-link to="/user/transactions" class="nav-link">
            <span class="icon">📈</span> Transactions
          </router-link>
          <router-link to="/user/profile" class="nav-link">
            <span class="icon">👤</span> Profil
          </router-link>
        </nav>
        <div class="user-menu">
          <NotificationBell />
          <span class="username">{{
            currentUser?.first_name || currentUser?.firstName || "Utilisateur"
          }}</span>
          <button @click="logout" class="logout-btn">Déconnexion</button>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="user-main">
      <router-view />
    </main>
  </div>
</template>

<script>
import authService from "@/services/authService";
import NotificationBell from "@/components/NotificationBell.vue";

export default {
  components: {
    NotificationBell,
  },
  name: "UserLayout",
  data() {
    return {
      currentUser: null,
    };
  },
  mounted() {
    this.loadCurrentUser();
  },
  methods: {
    loadCurrentUser() {
      this.currentUser = authService.getCurrentUser();
    },
    logout() {
      authService.logout();
      this.$router.push("/");
    },
  },
};
</script>

<style scoped>
.user-layout {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
}

.user-header {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.header-content {
  max-width: 1400px;
  margin: 0 auto;
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  gap: 2rem;
}

.logo h1 {
  margin: 0;
  font-size: 1.8rem;
  font-weight: bold;
}

.logo-image {
  max-height: 50px;
  max-width: 150px;
  height: auto;
  width: auto;
}

.navbar {
  display: flex;
  gap: 1.5rem;
  flex: 1;
}

.nav-link {
  color: white;
  text-decoration: none;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.95rem;
  cursor: pointer;
}

.nav-link:hover,
.nav-link.router-link-active {
  background-color: rgba(255, 255, 255, 0.2);
}

.icon {
  font-size: 1.2rem;
}

.user-menu {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.username {
  font-weight: 500;
}

.logout-btn {
  background-color: rgba(255, 255, 255, 0.2);
  border: 1px solid white;
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 0.9rem;
}

.logout-btn:hover {
  background-color: rgba(255, 255, 255, 0.3);
}

.user-main {
  flex: 1;
  max-width: 1400px;
  width: 100%;
  margin: 0 auto;
  padding: 2rem;
  background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
}

/* Responsive */
@media (max-width: 1024px) {
  .header-content {
    padding: 1rem 1.5rem;
  }

  .navbar {
    gap: 1rem;
  }

  .nav-link {
    font-size: 0.9rem;
    padding: 0.4rem 0.8rem;
  }
}

@media (max-width: 768px) {
  .header-content {
    flex-wrap: wrap;
    padding: 1rem;
    gap: 1rem;
  }

  .logo {
    order: 1;
  }

  .navbar {
    order: 3;
    flex-direction: row;
    flex-wrap: wrap;
    gap: 0.5rem;
    width: 100%;
    justify-content: center;
  }

  .nav-link {
    font-size: 0.85rem;
    padding: 0.4rem 0.6rem;
  }

  .icon {
    font-size: 1rem;
  }

  .user-menu {
    order: 2;
    width: auto;
    gap: 0.75rem;
  }

  .username {
    font-size: 0.9rem;
  }

  .logout-btn {
    padding: 0.4rem 0.8rem;
    font-size: 0.85rem;
  }

  .user-main {
    padding: 1rem;
  }
}

@media (max-width: 480px) {
  .header-content {
    flex-direction: column;
  }

  .logo-image {
    max-height: 40px;
  }

  .navbar {
    flex-direction: column;
    width: 100%;
  }

  .nav-link {
    width: 100%;
    justify-content: center;
  }

  .user-menu {
    width: 100%;
    justify-content: space-between;
  }
}
</style>
