import api from "./apiClient";

class ClientRequestService {
  // User: submit request
  async submitRequest(email) {
    const res = await api.post("/client-requests", { email });
    return res.data.data?.request || res.data.request || res.data;
  }

  // Admin: list all
  async getAllRequests() {
    const res = await api.get("/admin/client-requests");
    // Gérer la nouvelle structure de réponse standardisée
    return res.data.data || res.data;
  }

  async approveRequest(id, userId = null, password = null) {
    const payload = {};
    if (userId) payload.user_id = userId;
    if (password) payload.password = password;
    const res = await api.post(`/admin/client-requests/${id}/approve`, payload);
    return res.data.data?.request || res.data.request;
  }

  async rejectRequest(id) {
    const res = await api.post(`/admin/client-requests/${id}/reject`);
    return res.data.data?.request || res.data.request;
  }

  async getStats() {
    const list = await this.getAllRequests();
    const pending = list.filter((r) => !r.is_approved && !r.is_rejected).length;
    const approved = list.filter((r) => r.is_approved).length;
    const rejected = list.filter((r) => r.is_rejected).length;
    return { total: list.length, pending, approved, rejected };
  }
}

export default new ClientRequestService();
