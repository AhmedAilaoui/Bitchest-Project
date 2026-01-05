import api from "./apiClient";
import { normalizeImageUrl } from "@/utils/imageUtils";

class CryptoDataService {
  async getAllCryptocurrencies() {
    const res = await api.get("/cryptos/current");
    const data = res.data.data || res.data;
    return (Array.isArray(data) ? data : []).map((c) => ({
      id: c.id,
      name: c.name,
      symbol: c.symbol,
      logo: normalizeImageUrl(c.image, c.name, c.symbol),
      currentPrice: Number(c.current_price),
      change24h: Number(c.change24h ?? 0),
      marketCap: c.market_cap,
      status: c.in_stock ? "Active" : "Inactive",
    }));
  }

  async getCryptocurrency(id) {
    const res = await api.get(`/cryptos/${id}`);
    // Le backend retourne { success: true, message: "...", crypto: { crypto: {...}, history: [...], stats: {...} } }
    const responseData = res.data.data || res.data;
    // Si responseData.crypto existe et contient un objet avec une clé 'crypto', c'est la structure imbriquée
    const cryptoData = responseData.crypto || responseData;
    const crypto = cryptoData.crypto || cryptoData;
    const history = cryptoData.history || crypto.history || [];
    const stats = cryptoData.stats || crypto.stats || {};

    return {
      id: crypto.id,
      name: crypto.name,
      symbol: crypto.symbol,
      logo: normalizeImageUrl(crypto.image, crypto.name, crypto.symbol),
      currentPrice: Number(crypto.current_price),
      change24h: Number(crypto.change24h ?? 0),
      marketCap: crypto.market_cap,
      status: crypto.in_stock ? "Active" : "Inactive",
      priceHistory: history,
      stats: stats,
    };
  }

  // Price stats helper if needed separately
  async getPriceStats(id) {
    const res = await api.get(`/cryptos/${id}`);
    const { history, stats } = res.data;
    if (stats) return stats;
    if (!history) return { min: 0, max: 0, avg: 0, change30d: 0 };
    const prices = history.map((p) => p.price);
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    const avg = prices.reduce((a, b) => a + b, 0) / prices.length;
    const change30d =
      ((prices[prices.length - 1] - prices[0]) / prices[0]) * 100;
    return { min, max, avg, change30d };
  }

  /**
   * Récupère l'historique des prix pour une cryptomonnaie
   * @param {number} id - ID de la cryptomonnaie
   * @param {number} days - Nombre de jours (défaut: 30)
   * @returns {Promise<Array>}
   */
  async getPriceHistory(id, days = 30) {
    const res = await api.get(`/cryptos/${id}/history`, {
      params: { days },
    });
    const data = res.data.data || res.data;
    return data.history || [];
  }

  /**
   * Récupère les statistiques pour une cryptomonnaie
   * @param {number} id - ID de la cryptomonnaie
   * @param {string} window - Fenêtre de temps (30d, 7d, 90d)
   * @returns {Promise<Object>}
   */
  async getPriceStatsDetailed(id, window = "30d") {
    const res = await api.get(`/cryptos/${id}/stats`, {
      params: { window },
    });
    const data = res.data.data || res.data;
    return data.stats || {};
  }
}

export default new CryptoDataService();
