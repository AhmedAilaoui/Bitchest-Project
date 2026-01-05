<template>
  <div class="notification-bell-container">
    <button
      class="notification-bell"
      @click="toggleDropdown"
      :class="{ 'has-notifications': unreadCount > 0 }"
    >
      <span class="bell-icon">🔔</span>
      <span v-if="unreadCount > 0" class="notification-badge">
        {{ unreadCount > 99 ? "99+" : unreadCount }}
      </span>
    </button>

    <div v-if="showDropdown" class="notification-dropdown" @click.stop>
      <div class="dropdown-header">
        <h3>Notifications</h3>
        <div class="header-actions">
          <button
            v-if="unreadCount > 0"
            @click="markAllAsRead"
            class="btn-mark-all"
          >
            Tout marquer comme lu
          </button>
          <button @click="closeDropdown" class="btn-close">✕</button>
        </div>
      </div>

      <div class="notifications-list" v-if="notifications.length > 0">
        <div
          v-for="notification in notifications"
          :key="notification.id"
          class="notification-item"
          :class="{ unread: !notification.is_read }"
          @click="markAsRead(notification.id)"
        >
          <div class="notification-content">
            <p class="notification-message">{{ notification.message }}</p>
            <span class="notification-date">
              {{ formatDate(notification.created_at) }}
            </span>
          </div>
          <span v-if="!notification.is_read" class="unread-dot"></span>
        </div>
      </div>

      <div v-else class="empty-notifications">
        <p>🔕 Aucune notification</p>
      </div>
    </div>

    <!-- Overlay pour fermer le dropdown en cliquant à l'extérieur -->
    <div
      v-if="showDropdown"
      class="dropdown-overlay"
      @click="closeDropdown"
    ></div>
  </div>
</template>

<script>
import notificationService from "@/services/notificationService";

export default {
  name: "NotificationBell",
  data() {
    return {
      showDropdown: false,
      notifications: [],
      unreadCount: 0,
      refreshInterval: null,
    };
  },
  mounted() {
    this.loadNotifications();
    this.loadUnreadCount();
    // Rafraîchir toutes les 30 secondes
    this.refreshInterval = setInterval(() => {
      this.loadUnreadCount();
      if (this.showDropdown) {
        this.loadNotifications();
      }
    }, 30000);
  },
  beforeUnmount() {
    if (this.refreshInterval) {
      clearInterval(this.refreshInterval);
    }
  },
  methods: {
    async loadNotifications() {
      try {
        this.notifications = await notificationService.getAll();
      } catch (error) {
        console.error("Erreur lors du chargement des notifications:", error);
      }
    },
    async loadUnreadCount() {
      try {
        this.unreadCount = await notificationService.getUnreadCount();
      } catch (error) {
        console.error("Erreur lors du chargement du compteur:", error);
      }
    },
    async toggleDropdown() {
      this.showDropdown = !this.showDropdown;
      if (this.showDropdown) {
        await this.loadNotifications();
      }
    },
    closeDropdown() {
      this.showDropdown = false;
    },
    async markAsRead(id) {
      try {
        await notificationService.markAsRead(id);
        await this.loadNotifications();
        await this.loadUnreadCount();
      } catch (error) {
        console.error("Erreur lors du marquage comme lu:", error);
      }
    },
    async markAllAsRead() {
      try {
        await notificationService.markAllAsRead();
        await this.loadNotifications();
        await this.loadUnreadCount();
      } catch (error) {
        console.error("Erreur lors du marquage de toutes comme lues:", error);
      }
    },
    formatDate(dateString) {
      if (!dateString) return "";
      const date = new Date(dateString);
      const now = new Date();
      const diff = now - date;
      const minutes = Math.floor(diff / 60000);
      const hours = Math.floor(diff / 3600000);
      const days = Math.floor(diff / 86400000);

      if (minutes < 1) return "À l'instant";
      if (minutes < 60) return `Il y a ${minutes} min`;
      if (hours < 24) return `Il y a ${hours} h`;
      if (days < 7) return `Il y a ${days} j`;
      return date.toLocaleDateString("fr-FR", {
        day: "numeric",
        month: "short",
      });
    },
  },
};
</script>

<style scoped>
.notification-bell-container {
  position: relative;
}

.notification-bell {
  position: relative;
  background: none;
  border: none;
  cursor: pointer;
  padding: 8px 12px;
  border-radius: 8px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.notification-bell:hover {
  background: rgba(255, 255, 255, 0.1);
}

.notification-bell.has-notifications {
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%,
  100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

.bell-icon {
  font-size: 24px;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
}

.notification-badge {
  position: absolute;
  top: 4px;
  right: 4px;
  background: #ff5964;
  color: white;
  border-radius: 10px;
  padding: 2px 6px;
  font-size: 11px;
  font-weight: bold;
  min-width: 18px;
  text-align: center;
  border: 2px solid white;
}

.notification-dropdown {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 380px;
  max-height: 500px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  z-index: 1000;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.dropdown-header {
  padding: 16px 20px;
  border-bottom: 1px solid #e0e0e0;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.dropdown-header h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
}

.header-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.btn-mark-all {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-mark-all:hover {
  background: rgba(255, 255, 255, 0.3);
}

.btn-close {
  background: none;
  border: none;
  color: white;
  font-size: 20px;
  cursor: pointer;
  padding: 0;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
  transition: background 0.3s ease;
}

.btn-close:hover {
  background: rgba(255, 255, 255, 0.2);
}

.notifications-list {
  max-height: 400px;
  overflow-y: auto;
}

.notification-item {
  padding: 16px 20px;
  border-bottom: 1px solid #f0f0f0;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}

.notification-item:hover {
  background: #f8f9fa;
}

.notification-item.unread {
  background: #f0f4ff;
  border-left: 4px solid #667eea;
}

.notification-content {
  flex: 1;
}

.notification-message {
  margin: 0 0 6px 0;
  color: #1a1a2e;
  font-size: 14px;
  line-height: 1.5;
}

.notification-date {
  font-size: 12px;
  color: #999;
}

.unread-dot {
  width: 10px;
  height: 10px;
  background: #667eea;
  border-radius: 50%;
  flex-shrink: 0;
  margin-top: 4px;
}

.empty-notifications {
  padding: 40px 20px;
  text-align: center;
  color: #999;
}

.empty-notifications p {
  margin: 0;
  font-size: 16px;
}

.dropdown-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 999;
  background: transparent;
}

/* Scrollbar personnalisée */
.notifications-list::-webkit-scrollbar {
  width: 6px;
}

.notifications-list::-webkit-scrollbar-track {
  background: #f1f1f1;
}

.notifications-list::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 3px;
}

.notifications-list::-webkit-scrollbar-thumb:hover {
  background: #555;
}

/* Responsive */
@media (max-width: 768px) {
  .notification-dropdown {
    width: 320px;
    right: -20px;
  }
}
</style>

