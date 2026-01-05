<template>
  <div class="admin-container">
    <aside class="admin-sidebar">
      <div class="admin-logo">
        <img
          src="@/assets/img/bitchest_logo.png"
          alt="BitChest Logo"
          class="logo-image"
        />
      </div>

      <nav class="admin-nav">
        <router-link
          to="/admin"
          class="nav-item"
          :class="{ active: $route.path === '/admin' }"
          @click="activeMenu = 'dashboard'"
        >
          <span class="nav-icon">📊</span>
          <span class="nav-label">Dashboard</span>
        </router-link>

        <router-link
          to="/admin/clients"
          class="nav-item"
          :class="{ active: $route.path.includes('clients') }"
          @click="activeMenu = 'clients'"
        >
          <span class="nav-icon">📋</span>
          <span class="nav-label">Demandes Clients</span>
        </router-link>

        <router-link
          to="/admin/users"
          class="nav-item"
          :class="{ active: $route.path.includes('users') }"
          @click="activeMenu = 'users'"
        >
          <span class="nav-icon">👥</span>
          <span class="nav-label">Utilisateurs</span>
        </router-link>

        <router-link
          to="/admin/cryptocurrencies"
          class="nav-item"
          :class="{ active: $route.path.includes('cryptocurrencies') }"
          @click="activeMenu = 'crypto'"
        >
          <span class="nav-icon">💰</span>
          <span class="nav-label">Crypto-monnaies</span>
        </router-link>

        <router-link
          to="/admin/profile"
          class="nav-item"
          :class="{ active: $route.path.includes('profile') }"
          @click="activeMenu = 'profile'"
        >
          <span class="nav-icon">⚙️</span>
          <span class="nav-label">Mon Profil</span>
        </router-link>
      </nav>

      <div class="admin-footer">
        <button class="btn-logout" @click="handleLogout">
          <span class="nav-icon">🚪</span>
          Déconnexion
        </button>
      </div>
    </aside>

    <main class="admin-content">
      <header class="admin-header">
        <div class="header-title">
          <h1>{{ getPageTitle }}</h1>
        </div>
        <div class="header-user">
          <NotificationBell />
          <div class="user-info">
            <span class="user-name"
              >{{
                currentUser?.first_name || currentUser?.firstName || "Admin"
              }}
              {{ currentUser?.last_name || currentUser?.lastName || "" }}</span
            >
            <span class="user-role">Administrateur</span>
          </div>
          <img
            v-if="currentUser?.photo"
            :src="currentUser.photo"
            :alt="currentUser?.first_name || currentUser?.firstName"
            class="user-avatar"
          />
          <div v-else class="user-avatar-placeholder">
            {{
              (currentUser?.first_name?.[0] ||
                currentUser?.firstName?.[0] ||
                "A") +
              (currentUser?.last_name?.[0] || currentUser?.lastName?.[0] || "")
            }}
          </div>
        </div>
      </header>

      <div class="admin-main">
        <router-view />
      </div>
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
  name: "AdminLayout",
  data() {
    return {
      activeMenu: "dashboard",
      currentUser: authService.getCurrentUser(),
    };
  },
  computed: {
    getPageTitle() {
      const titles = {
        "/admin": "Tableau de Bord",
        "/admin/clients": "Gestion des Demandes Clients",
        "/admin/users": "Gestion des Utilisateurs",
        "/admin/cryptocurrencies": "Gestion des Crypto-monnaies",
        "/admin/profile": "Mon Profil Administrateur",
      };
      return titles[this.$route.path] || "Admin";
    },
  },
  methods: {
    handleLogout() {
      authService.logout();
      this.$router.push("/");
    },
    updateUserPhoto() {
      // Recharger l'utilisateur depuis authService
      this.currentUser = authService.getCurrentUser();
    },
  },
  mounted() {
    // Charger l'utilisateur depuis authService
    this.currentUser = authService.getCurrentUser();

    // Écouter les changements de profil
    window.addEventListener("admin-profile-updated", this.updateUserPhoto);
  },
  beforeUnmount() {
    window.removeEventListener("admin-profile-updated", this.updateUserPhoto);
  },
};
</script>

<style scoped>
.admin-container {
  display: flex;
  min-height: 100vh;
  background: #f5f5f5;
}

.admin-sidebar {
  width: 280px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: #fff;
  padding: 20px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  position: fixed;
  height: 100vh;
  overflow-y: auto;
  z-index: 50;
}

.admin-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 30px;
  padding: 15px;
  background: rgba(1, 255, 25, 0.1);
  border-radius: 10px;
  border: 2px solid #01ff19;
}

.logo-image {
  max-width: 100%;
  height: auto;
  max-height: 80px;
}

.logo-icon {
  font-size: 28px;
}

.logo-text {
  color: #01ff19;
}

.admin-nav {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 30px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 10px;
  color: #ccc;
  text-decoration: none;
  transition: all 0.3s ease;
  font-weight: 500;
  cursor: pointer;
}

.nav-item:hover {
  background: rgba(1, 255, 25, 0.1);
  color: #01ff19;
  border-left: 3px solid #01ff19;
}

.nav-item.active {
  background: linear-gradient(
    135deg,
    rgba(1, 255, 25, 0.2) 0%,
    rgba(53, 167, 255, 0.1) 100%
  );
  color: #01ff19;
  border-left: 3px solid #01ff19;
}

.nav-icon {
  font-size: 20px;
}

.nav-label {
  flex: 1;
}

.admin-footer {
  margin-top: auto;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.btn-logout {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  background: #ff5964;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-logout:hover {
  background: #ff7f82;
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(255, 89, 100, 0.3);
}

.admin-content {
  flex: 1;
  margin-left: 280px;
  display: flex;
  flex-direction: column;
}

.admin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 30px;
  background: #fff;
  border-bottom: 1px solid #e0e0e0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.header-title h1 {
  margin: 0;
  font-size: 28px;
  color: #1a1a2e;
  font-weight: 700;
}

.header-user {
  display: flex;
  align-items: center;
  gap: 15px;
}

.user-info {
  display: flex;
  flex-direction: column;
  text-align: right;
}

.user-name {
  font-weight: 600;
  color: #1a1a2e;
  font-size: 14px;
}

.user-role {
  font-size: 12px;
  color: #999;
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 2px solid #01ff19;
  object-fit: cover;
}

.user-avatar-placeholder {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 2px solid #01ff19;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: bold;
  font-size: 14px;
}

.admin-main {
  flex: 1;
  padding: 30px;
  overflow-y: auto;
}

@media (max-width: 1024px) {
  .admin-sidebar {
    width: 240px;
  }

  .admin-content {
    margin-left: 240px;
  }
}

@media (max-width: 768px) {
  .admin-sidebar {
    position: absolute;
    left: -280px;
    height: 100%;
    transition: left 0.3s ease;
  }

  .admin-sidebar.open {
    left: 0;
  }

  .admin-content {
    margin-left: 0;
  }

  .admin-header {
    padding: 15px 20px;
  }

  .admin-main {
    padding: 15px;
  }
}
</style>
