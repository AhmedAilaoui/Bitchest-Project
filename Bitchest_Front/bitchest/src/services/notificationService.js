import api from "./apiClient";

class NotificationService {
  async getAll() {
    const res = await api.get("/notifications");
    const data = res.data.data || res.data;
    return Array.isArray(data) ? data : [];
  }

  async markAsRead(id) {
    const res = await api.post(`/notifications/${id}/read`);
    return res.data.data?.updated || res.data.updated || false;
  }

  async markAllAsRead() {
    const res = await api.post("/notifications/read-all");
    return res.data.data?.count || res.data.count || 0;
  }

  async getUnreadCount() {
    try {
      const res = await api.get("/notifications/unread-count");
      return res.data.data?.count || res.data.count || 0;
    } catch (error) {
      // Fallback: compter depuis la liste complète
      const notifications = await this.getAll();
      return notifications.filter(n => !n.is_read).length;
    }
  }
}

export default new NotificationService();

