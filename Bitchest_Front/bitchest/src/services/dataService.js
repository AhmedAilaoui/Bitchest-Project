import api from "./apiClient";

class DataService {
  // Users (admin)
  async getAllUsers() {
    const res = await api.get("/admin/users");
    const data = res.data.data || res.data;
    return Array.isArray(data) ? data : [];
  }

  async getUserById(id) {
    const res = await api.get(`/admin/users/${id}`);
    return res.data.data?.user || res.data.user || res.data;
  }

  async addUser(user) {
    const res = await api.post("/admin/users", {
      first_name: user.firstName,
      last_name: user.lastName,
      email: user.email,
      password: user.password,
      password_confirmation: user.passwordConfirmation || user.password,
      role: user.role || "user",
    });
    return res.data.data?.user || res.data.user || res.data;
  }

  async updateUser(id, data) {
    const payload = {};
    if (data.firstName) payload.first_name = data.firstName;
    if (data.lastName) payload.last_name = data.lastName;
    if (data.email) payload.email = data.email;
    if (data.role) payload.role = data.role;
    const res = await api.put(`/admin/users/${id}`, payload);
    return res.data.data?.user || res.data.user || res.data;
  }

  async deleteUser(id) {
    await api.delete(`/admin/users/${id}`);
    return true;
  }

  async getAdminUserTransactions(id) {
    const res = await api.get(`/admin/users/${id}/transactions`);
    const data = res.data.data || res.data;
    return {
      transactions: data.transactions || [],
      stats: data.stats || {
        total_transactions: 0,
        total_buy: 0,
        total_sell: 0,
        cancelled: 0,
      },
    };
  }

  // Cryptocurrencies (admin CRUD)
  async addCryptocurrency(crypto) {
    const res = await api.post("/admin/cryptos", {
      name: crypto.name,
      symbol: crypto.symbol,
      current_price: crypto.currentPrice,
      change24h: crypto.change24h ?? 0,
      market_cap: crypto.marketCap ?? 0,
      in_stock: crypto.in_stock ?? true,
      image: crypto.image || crypto.logo || null,
    });
    return res.data.data?.crypto || res.data.crypto || res.data;
  }

  async updateCryptocurrency(id, data) {
    const payload = {};
    if (data.name) payload.name = data.name;
    if (data.symbol) payload.symbol = data.symbol;
    if (data.currentPrice !== undefined)
      payload.current_price = data.currentPrice;
    if (data.change24h !== undefined) payload.change24h = data.change24h;
    if (data.marketCap !== undefined) payload.market_cap = data.marketCap;
    if (data.in_stock !== undefined) payload.in_stock = data.in_stock;
    if (data.image || data.logo) payload.image = data.image || data.logo;

    const res = await api.put(`/admin/cryptos/${id}`, payload);
    return res.data.data?.crypto || res.data.crypto || res.data;
  }

  async deleteCryptocurrency(id) {
    await api.delete(`/admin/cryptos/${id}`);
    return true;
  }

  // Dashboard stats (admin)
  async getStats() {
    const res = await api.get("/admin/dashboard");
    const data = res.data.data || res.data;

    // Adapter la structure pour correspondre au frontend
    return {
      totalUsers: data.users?.total || 0,
      totalCryptos: data.cryptos?.total || 0,
      totalTransactions: data.transactions?.total || 0,
      totalVolume: data.transactions?.buy_volume || 0,
      totalRevenue: data.transactions?.sell_volume || 0,
      activeUsers: data.users?.clients || 0,
      activeCryptos: data.cryptos?.in_stock || 0,
      pendingTransactions: 0, // À adapter selon le backend
      onlineUsers: 0, // À adapter selon le backend
      // Ajouter d'autres champs selon les besoins
      ...data,
    };
  }

  // Activity log (placeholder)
  getActivityLog() {
    return [
      {
        id: 1,
        icon: "✅",
        text: "Nouvel utilisateur inscrit",
        time: "Il y a 2 minutes",
      },
      {
        id: 2,
        icon: "💳",
        text: "Nouvelle crypto ajoutée",
        time: "Il y a 1 heure",
      },
      {
        id: 3,
        icon: "🔄",
        text: "Transactions traitées",
        time: "Il y a 3 heures",
      },
      { id: 4, icon: "⚠️", text: "Mise à jour système", time: "Il y a 1 jour" },
    ];
  }

  // User wallet and stats
  async getUserWallet() {
    const res = await api.get("/wallet");
    const data = res.data.data || res.data;

    // Le backend retourne cash_balance (snake_case) directement dans la réponse
    // Adapter la structure pour le frontend
    const wallet = data.wallet || data;
    const cashBalance =
      data.cash_balance !== undefined
        ? data.cash_balance
        : wallet?.balance !== undefined
        ? wallet.balance
        : 0;

    console.log("🔍 dataService.getUserWallet - Données reçues:", {
      rawData: data,
      cash_balance: data.cash_balance,
      wallet_balance: wallet?.balance,
      finalCashBalance: cashBalance,
    });

    return {
      wallet: wallet,
      holdings: data.holdings || data.cryptoWallets || [],
      totalValue: data.total_value || 0,
      cashBalance: Number(cashBalance) || 0,
      cash_balance: Number(cashBalance) || 0, // Garder les deux formats pour compatibilité
      currency: data.currency || wallet?.currency || "EUR",
    };
  }

  async getUserStats() {
    const res = await api.get("/stats");
    const data = res.data.data || res.data;

    return {
      transactionsCount: data.transactions_count || 0,
      buyVolumeEur: data.buy_volume_eur || 0,
      sellVolumeEur: data.sell_volume_eur || 0,
      holdingsCount: data.holdings_count || 0,
      cashBalance: data.cash_balance || 0,
      currency: data.currency || "EUR",
    };
  }

  async getUserTransactions() {
    const res = await api.get("/transactions");
    const data = res.data.data || res.data;
    return Array.isArray(data) ? data : [];
  }

  // Transactions (buy/sell)
  async buyCrypto(cryptoId, quantity) {
    const res = await api.post("/crypto/buy", {
      crypto_id: cryptoId,
      quantity: quantity,
    });
    return res.data.data?.transaction || res.data.transaction || res.data;
  }

  async sellCrypto(cryptoId, quantity) {
    const res = await api.post("/crypto/sell", {
      crypto_id: cryptoId,
      quantity: quantity,
    });
    return res.data.data?.transaction || res.data.transaction || res.data;
  }
}

export default new DataService();
