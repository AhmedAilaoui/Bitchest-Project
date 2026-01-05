<template>
  <div class="dashboard-container">
    <!-- Hero Section -->
    <div class="hero-section">
      <div class="hero-content">
        <div class="hero-left">
          <h1 class="hero-title">
            Bienvenue,
            <span class="accent">{{
              currentUser?.first_name || currentUser?.firstName || "Utilisateur"
            }}</span>
            👋
          </h1>
          <p class="hero-subtitle">
            Gérez votre portefeuille de cryptomonnaies en temps réel
          </p>
        </div>
        <div class="hero-card">
          <div class="card-top">
            <span class="card-label">Solde Total</span>
            <div
              class="badge"
              :class="Number(performanceComputed || 0) >= 0 ? 'up' : 'down'"
            >
              <span class="badge-arrow">{{
                Number(performanceComputed || 0) >= 0 ? "↗" : "↘"
              }}</span>
              {{ Math.abs(Number(performanceComputed || 0)).toFixed(2) }}%
            </div>
          </div>
          <h2 class="card-amount">
            {{ Number(totalBalance || 0).toFixed(2) }} €
          </h2>
          <p class="card-period">Solde total</p>
        </div>
      </div>
    </div>

    <!-- Stats Section -->
    <div class="stats-section">
      <div class="stat-item">
        <div class="stat-icon assets">🪙</div>
        <div class="stat-info">
          <p class="stat-label">Actifs</p>
          <p class="stat-number">{{ portfolio.length }}</p>
        </div>
      </div>

      <div class="stat-item">
        <div class="stat-icon portfolio">💼</div>
        <div class="stat-info">
          <p class="stat-label">Portefeuille</p>
          <p class="stat-number">
            {{ Number(portfolioValue || 0).toFixed(0) }} €
          </p>
        </div>
      </div>

      <div class="stat-item">
        <div class="stat-icon transactions">📊</div>
        <div class="stat-info">
          <p class="stat-label">Transactions</p>
          <p class="stat-number">{{ transactionCount }}</p>
          <p class="stat-subtitle">
            Achat: {{ Number(buyVolumeEur || 0).toFixed(0) }} € | Vente:
            {{ Number(sellVolumeEur || 0).toFixed(0) }} €
          </p>
        </div>
      </div>

      <div class="stat-item">
        <div
          class="stat-icon performance"
          :class="gainLoss >= 0 ? 'positive' : 'negative'"
        >
          📈
        </div>
        <div class="stat-info">
          <p class="stat-label">Gain/Perte</p>
          <p
            class="stat-number"
            :class="gainLoss >= 0 ? 'positive' : 'negative'"
          >
            {{ gainLoss >= 0 ? "+" : ""
            }}{{ Number(gainLoss || 0).toFixed(2) }} €
          </p>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid">
      <!-- Portfolio Column -->
      <div class="column portfolio-column">
        <div class="section-card">
          <div class="card-header">
            <h2 class="card-title">🏆 Mon Portefeuille</h2>
            <span class="badge-count">{{ portfolio.length }}</span>
          </div>

          <div v-if="loading" class="empty-state">
            <p class="empty-text">Chargement...</p>
          </div>
          <div v-else-if="portfolio.length === 0" class="empty-state">
            <p class="empty-icon">📭</p>
            <p class="empty-text">
              Aucune cryptomonnaie dans votre portefeuille
            </p>
          </div>

          <div v-else class="portfolio-items">
            <div
              v-for="crypto in portfolio"
              :key="crypto.id"
              class="portfolio-item"
            >
              <div
                class="item-header"
                @click="viewCryptoDetails(crypto)"
                style="cursor: pointer"
              >
                <img :src="crypto.logo" :alt="crypto.name" class="item-logo" />
                <div class="item-title">
                  <p class="item-name">{{ crypto.name }}</p>
                  <p class="item-symbol">{{ crypto.symbol }}</p>
                </div>
              </div>

              <div class="item-stats">
                <div class="stat-row">
                  <span class="label">Quantité</span>
                  <span class="value">{{ crypto.quantity.toFixed(4) }}</span>
                </div>
                <div class="stat-row">
                  <span class="label">Valeur</span>
                  <span class="value amount"
                    >{{
                      (crypto.quantity * crypto.currentPrice).toFixed(2)
                    }}
                    €</span
                  >
                </div>
              </div>

              <div class="item-footer">
                <span
                  class="change"
                  :class="crypto.change24h >= 0 ? 'up' : 'down'"
                >
                  {{ crypto.change24h >= 0 ? "+" : ""
                  }}{{ crypto.change24h.toFixed(2) }}%
                </span>
                <button class="btn-trade" @click="buyCrypto(crypto)">
                  Acheter
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Cryptos Column -->
      <div class="column cryptos-column">
        <div class="section-card">
          <div class="card-header">
            <h2 class="card-title">💎 Cryptos Disponibles</h2>
          </div>

          <div class="search-container">
            <input
              v-model="searchCrypto"
              type="text"
              class="search-field"
              placeholder="Rechercher une crypto..."
            />
          </div>

          <div class="cryptos-items">
            <div v-if="filteredCryptos.length === 0" class="no-results">
              <p>Aucune cryptomonnaie trouvée</p>
            </div>

            <div
              v-for="crypto in filteredCryptos"
              :key="crypto.id"
              class="crypto-item"
            >
              <div class="crypto-header">
                <img
                  :src="crypto.logo"
                  :alt="crypto.name"
                  class="crypto-logo"
                />
                <div class="crypto-info">
                  <p class="crypto-name">{{ crypto.name }}</p>
                  <p class="crypto-symbol">{{ crypto.symbol }}</p>
                </div>
              </div>

              <div class="crypto-price">
                <p class="price">{{ crypto.currentPrice.toFixed(2) }} €</p>
                <p
                  class="change"
                  :class="crypto.change24h >= 0 ? 'up' : 'down'"
                >
                  {{ crypto.change24h >= 0 ? "+" : ""
                  }}{{ crypto.change24h.toFixed(2) }}%
                </p>
              </div>

              <button class="btn-buy" @click="buyCrypto(crypto)">
                Acheter
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Transactions Section -->
    <div class="transactions-card">
      <div class="card-header">
        <h2 class="card-title">📋 Transactions Récentes</h2>
        <span class="transaction-count">{{ recentTransactions.length }}</span>
      </div>

      <div class="table-wrapper">
        <div v-if="loading" class="loading-state">
          <p>Chargement des transactions...</p>
        </div>
        <div v-else-if="recentTransactions.length === 0" class="empty-state">
          <p>Aucune transaction récente</p>
        </div>
        <table v-else class="transactions-table">
          <thead>
            <tr>
              <th class="col-type">Type</th>
              <th class="col-crypto">Cryptomonnaie</th>
              <th class="col-qty">Quantité</th>
              <th class="col-amount">Montant</th>
              <th class="col-date">Date</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="tx in recentTransactions" :key="tx.id" class="tx-row">
              <td class="col-type">
                <span class="badge-tx" :class="tx.type.toLowerCase()">
                  {{ tx.type }}
                </span>
              </td>
              <td class="col-crypto">{{ tx.crypto_name }}</td>
              <td class="col-qty">{{ tx.quantity.toFixed(4) }}</td>
              <td class="col-amount">
                {{
                  tx.total_value
                    ? tx.total_value.toFixed(2)
                    : (tx.quantity * tx.price).toFixed(2)
                }}
                €
              </td>
              <td class="col-date">{{ formatDate(tx.date) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Trading Modal -->
    <div
      v-if="showTradingModal"
      class="modal-overlay"
      @click="showTradingModal = false"
    >
      <div class="modal-box" @click.stop>
        <div class="modal-top">
          <h3 class="modal-title">
            {{ tradeType === "buy" ? "Acheter" : "Vendre" }}
            <span class="crypto-name-modal">{{ selectedCrypto?.name }}</span>
          </h3>
          <button class="modal-close" @click="showTradingModal = false">
            ✕
          </button>
        </div>

        <div class="modal-content">
          <div class="form-group">
            <label class="form-label">Action</label>
            <select v-model="tradeType" class="form-input select-field">
              <option value="buy">Acheter</option>
              <option value="sell">Vendre</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Quantité</label>
            <input
              v-model.number="tradeQuantity"
              type="number"
              class="form-input"
              placeholder="0.0000"
              step="0.0001"
              min="0"
            />
          </div>

          <div class="form-info">
            <span class="info-label">Montant estimé</span>
            <span class="info-value">
              {{
                (tradeQuantity * (selectedCrypto?.currentPrice || 0)).toFixed(2)
              }}
              €
            </span>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn-cancel" @click="showTradingModal = false">
            Annuler
          </button>
          <button class="btn-execute" @click="executeTrade">
            {{ tradeType === "buy" ? "Acheter" : "Vendre" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import cryptoDataService from "@/services/cryptoDataService";
import authService from "@/services/authService";
import dataService from "@/services/dataService";
import { normalizeImageUrl } from "@/utils/imageUtils";

export default {
  name: "UserDashboard",
  data() {
    return {
      currentUser: null,
      cashBalance: 0,
      transactionCount: 0,
      buyVolumeEur: 0,
      sellVolumeEur: 0,
      holdingsCount: 0,
      portfolio: [],
      allCryptos: [],
      searchCrypto: "",
      recentTransactions: [],
      loading: false,
      showTradingModal: false,
      selectedCrypto: null,
      tradeType: "buy",
      tradeQuantity: 0,
    };
  },
  computed: {
    // Valeur du portefeuille (cryptos uniquement, sans le solde EUR)
    // Utilisé pour l'affichage dans les cartes de stats
    portfolioValue() {
      const value = this.portfolio.reduce((sum, crypto) => {
        const quantity = Number(crypto.quantity) || 0;
        const price = Number(crypto.currentPrice) || 0;
        return Number(sum) + quantity * price;
      }, 0);
      return Number(value) || 0;
    },
    // Calcul réactif du solde total (valeur des cryptos + solde EUR)
    // IMPORTANT: Cette formule doit être identique à celle de UserWallet.vue
    totalBalance() {
      // Calculer la valeur totale des cryptos
      const portfolioValue = this.portfolio.reduce((sum, crypto) => {
        const quantity = Number(crypto.quantity) || 0;
        const price = Number(crypto.currentPrice) || 0;
        return Number(sum) + quantity * price;
      }, 0);
      // Ajouter le solde EUR
      const cashBalance = Number(this.cashBalance) || 0;
      const total = Number(portfolioValue) + Number(cashBalance);

      console.log("💰 Dashboard totalBalance computed:", {
        portfolioValue,
        cashBalance,
        total,
        portfolioLength: this.portfolio.length,
      });

      return total;
    },
    // Calcul du gain/perte basé sur le change24h (même logique que UserWallet.vue)
    gainLoss() {
      // Calcul approximatif basé sur le change24h
      const value = this.portfolio.reduce((sum, crypto) => {
        const quantity = Number(crypto?.quantity) || 0;
        const price = Number(crypto?.currentPrice) || 0;
        const change = Number(crypto?.change24h) || 0;
        const cryptoValue = quantity * price;
        return Number(sum) + (cryptoValue * change) / 100;
      }, 0);
      return Number(value) || 0;
    },
    // Calcul de la performance basé sur le gainLoss et la valeur du portefeuille
    performanceComputed() {
      if (this.portfolioValue > 0) {
        return ((this.gainLoss / this.portfolioValue) * 100).toFixed(2);
      }
      return 0;
    },
    filteredCryptos() {
      if (!this.searchCrypto) return this.allCryptos;
      const search = this.searchCrypto.toLowerCase();
      return this.allCryptos.filter(
        (crypto) =>
          crypto.name.toLowerCase().includes(search) ||
          crypto.symbol.toLowerCase().includes(search)
      );
    },
  },
  async mounted() {
    this.loadCurrentUser();
    await this.loadDashboardData();
  },
  methods: {
    loadCurrentUser() {
      this.currentUser = authService.getCurrentUser();
    },
    async loadDashboardData() {
      this.loading = true;
      try {
        const [cryptos, wallet, stats, transactions] = await Promise.all([
          cryptoDataService.getAllCryptocurrencies(),
          dataService.getUserWallet(),
          dataService.getUserStats(),
          dataService.getUserTransactions(),
        ]);

        this.allCryptos = cryptos || [];

        // Traiter les données du wallet
        const walletData = wallet || {};
        const holdings = walletData.holdings || [];

        // Le backend retourne cash_balance (snake_case) dans WalletService
        // Le service frontend adapte en cashBalance (camelCase)
        // Extraire le solde EUR - sera utilisé dans la computed property totalBalance
        const rawBalance =
          walletData.cashBalance ||
          walletData.cash_balance ||
          walletData.wallet?.balance ||
          0;
        const newCashBalance = Number(rawBalance) || 0;

        // Mettre à jour cashBalance - Vue 3 détecte automatiquement les changements
        this.cashBalance = newCashBalance;

        // Mapper le portefeuille avec les prix actuels des cryptos
        // IMPORTANT: Utiliser h.price en priorité (prix actuel depuis le backend)
        // puis crypto?.currentPrice comme fallback pour garantir la cohérence
        this.portfolio = holdings.map((h) => {
          const crypto = this.allCryptos.find((c) => c.id === h.crypto_id);
          const cryptoName = h.name || crypto?.name || "Inconnu";
          const imagePath = h.image || crypto?.logo || crypto?.image || "";
          // Utiliser le prix du backend (h.price) qui est toujours à jour
          const currentPrice =
            parseFloat(h.price) || parseFloat(crypto?.currentPrice) || 0;
          return {
            id: h.crypto_id,
            name: cryptoName,
            symbol: h.symbol || crypto?.symbol || "",
            logo: normalizeImageUrl(imagePath, cryptoName),
            quantity: parseFloat(h.quantity) || 0,
            currentPrice: currentPrice,
            change24h: parseFloat(crypto?.change24h) || 0,
          };
        });

        // Mettre à jour cashBalance
        this.cashBalance = newCashBalance;

        console.log("🔍 Dashboard - Wallet Data:", {
          walletData,
          cashBalance: this.cashBalance,
          newCashBalance,
          rawBalance,
          walletBalance: walletData.wallet?.balance,
          portfolioLength: this.portfolio.length,
          holdingsLength: holdings.length,
        });

        // Traiter les statistiques depuis l'API
        // Le backend retourne directement les valeurs au niveau racine (exemple Postman)
        // Le service dataService.getUserStats() adapte déjà les noms en camelCase
        this.transactionCount =
          stats.transactions_count || stats.transactionsCount || 0;
        this.buyVolumeEur = parseFloat(
          stats.buy_volume_eur || stats.buyVolumeEur || 0
        );
        this.sellVolumeEur = parseFloat(
          stats.sell_volume_eur || stats.sellVolumeEur || 0
        );
        this.holdingsCount = stats.holdings_count || stats.holdingsCount || 0;

        console.log("📊 Dashboard Stats:", {
          transactionCount: this.transactionCount,
          buyVolumeEur: this.buyVolumeEur,
          sellVolumeEur: this.sellVolumeEur,
          holdingsCount: this.holdingsCount,
          rawStats: stats,
        });

        // Traiter les transactions récentes (limiter à 10)
        this.recentTransactions = (transactions || [])
          .slice(0, 10)
          .map((tx) => ({
            id: tx.id,
            type: tx.type || "Achat",
            crypto_id: tx.crypto_id || null,
            crypto_name: tx.crypto_name || "Inconnu",
            symbol: tx.symbol || "",
            quantity: parseFloat(tx.quantity) || 0,
            price: parseFloat(tx.price) || 0,
            total_value:
              parseFloat(tx.total_value) ||
              parseFloat(tx.quantity) * parseFloat(tx.price) ||
              0,
            date: new Date(tx.date),
            status: tx.status || "Complété",
          }));
      } catch (error) {
        console.error("Erreur lors du chargement des données:", error);
        this.allCryptos = [];
        this.portfolio = [];
        this.recentTransactions = [];
      } finally {
        this.loading = false;
      }
    },
    formatDate(date) {
      if (!date) return "";
      const d = date instanceof Date ? date : new Date(date);
      return new Intl.DateTimeFormat("fr-FR", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      }).format(d);
    },
    buyCrypto(crypto) {
      this.selectedCrypto = crypto;
      this.tradeType = "buy";
      this.tradeQuantity = 0;
      this.showTradingModal = true;
    },
    async executeTrade() {
      if (!this.selectedCrypto || this.tradeQuantity <= 0) {
        alert("Veuillez entrer une quantité valide");
        return;
      }

      try {
        if (this.tradeType === "buy") {
          await dataService.buyCrypto(
            this.selectedCrypto.id,
            this.tradeQuantity
          );
        } else {
          await dataService.sellCrypto(
            this.selectedCrypto.id,
            this.tradeQuantity
          );
        }
        // Recharger toutes les données du dashboard (wallet, portfolio, transactions)
        await this.loadDashboardData();

        // Forcer la mise à jour de Vue pour s'assurer que les computed properties se recalculent
        await this.$nextTick();

        // Vérifier que le solde a été mis à jour
        console.log("🔍 Après transaction - Solde:", {
          cashBalance: this.cashBalance,
          portfolioValue: this.portfolioValue,
          totalBalance: this.totalBalance,
          portfolio: this.portfolio.length,
        });

        this.showTradingModal = false;
        alert("✅ Transaction effectuée avec succès !");
      } catch (e) {
        const msg =
          e?.response?.data?.message ||
          e?.message ||
          "Erreur lors de la transaction";
        alert(`❌ ${msg}`);
        console.error("Erreur lors de la transaction:", e);
      }
    },
    viewCryptoDetails(crypto) {
      this.$router.push(`/user/crypto/${crypto.id}`);
    },
  },
};
</script>

<style scoped>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

.dashboard-container {
  background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
  min-height: 100vh;
  padding: 40px 20px;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

/* Hero Section */
.hero-section {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 20px;
  padding: 40px;
  margin-bottom: 40px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: white;
  box-shadow: 0 15px 40px rgba(102, 126, 234, 0.2);
}

.hero-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 40px;
  flex: 1;
}

.hero-left {
  flex: 1;
}

.hero-title {
  font-size: 42px;
  font-weight: 800;
  color: white;
  margin-bottom: 8px;
  line-height: 1.2;
}

.hero-title .accent {
  color: #ffffff;
  font-weight: 900;
}

.hero-subtitle {
  font-size: 16px;
  color: rgba(255, 255, 255, 0.9);
  margin-bottom: 20px;
}

.hero-card {
  background: rgba(255, 255, 255, 0.15);
  backdrop-filter: blur(10px);
  padding: 25px;
  border-radius: 16px;
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.2);
  min-width: 280px;
}

.card-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.card-label {
  font-size: 14px;
  opacity: 0.9;
}

.badge {
  background: rgba(255, 255, 255, 0.2);
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 5px;
}

.badge.up .badge-arrow {
  color: #4ade80;
}

.badge.down .badge-arrow {
  color: #ef4444;
}

.card-amount {
  font-size: 40px;
  font-weight: 900;
  margin-bottom: 8px;
}

.card-period {
  font-size: 14px;
  opacity: 0.85;
}

/* Stats Section */
.stats-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.stat-item {
  background: white;
  padding: 24px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.stat-item:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
  transform: translateY(-4px);
}

.stat-icon {
  font-size: 32px;
  width: 60px;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
  border-radius: 12px;
  flex-shrink: 0;
}

.stat-info {
  flex: 1;
}

.stat-label {
  font-size: 12px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 6px;
}

.stat-number {
  font-size: 24px;
  font-weight: 700;
  color: #667eea;
}

.stat-subtitle {
  font-size: 10px;
  color: #9ca3af;
  margin-top: 4px;
  line-height: 1.4;
}

.stat-number.positive {
  color: #4ade80;
}

.stat-number.negative {
  color: #ef4444;
}

/* Content Grid */
.content-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 30px;
  margin-bottom: 40px;
}

.column {
  display: flex;
  flex-direction: column;
}

.section-card {
  background: white;
  border-radius: 16px;
  padding: 30px;
  height: 100%;
  display: flex;
  flex-direction: column;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
}

.section-card:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  padding-bottom: 20px;
  border-bottom: 2px solid #e5e7eb;
}

.card-title {
  font-size: 20px;
  font-weight: 700;
  color: #1f2937;
  position: relative;
  padding-left: 12px;
}

.card-title::before {
  content: "";
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 20px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 2px;
}

.badge-count {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

/* Portfolio Items */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #6b7280;
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 15px;
}

.empty-text {
  font-size: 16px;
}

.portfolio-items {
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.portfolio-item {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
  transition: all 0.3s ease;
}

.portfolio-item:hover {
  background: white;
  border-color: #667eea;
  box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
}

.item-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.item-logo {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: contain;
}

.item-title {
  flex: 1;
}

.item-name {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 2px;
}

.item-symbol {
  font-size: 12px;
  color: #9ca3af;
}

.item-stats {
  display: flex;
  gap: 20px;
  margin-bottom: 12px;
  padding-bottom: 12px;
  border-bottom: 1px solid #e5e7eb;
}

.stat-row {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.stat-row .label {
  font-size: 11px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-row .value {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.stat-row .value.amount {
  color: #667eea;
  font-size: 15px;
}

.item-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.change {
  font-size: 13px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 6px;
}

.change.up {
  background: #dcfce7;
  color: #15803d;
}

.change.down {
  background: #fee2e2;
  color: #b91c1c;
}

.btn-trade {
  padding: 8px 16px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-trade:hover {
  transform: scale(1.05);
  box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
}

/* Cryptos Items */
.search-container {
  margin-bottom: 20px;
}

.search-field {
  width: 100%;
  padding: 12px 16px;
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  color: #1f2937;
  font-size: 14px;
  transition: all 0.3s ease;
}

.search-field:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.search-field::placeholder {
  color: #9ca3af;
}

.cryptos-items {
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.no-results {
  text-align: center;
  padding: 40px 20px;
  color: #6b7280;
}

.crypto-item {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
  transition: all 0.3s ease;
  display: flex;
  flex-direction: column;
}

.crypto-item:hover {
  background: white;
  border-color: #667eea;
  box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
}

.crypto-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.crypto-logo {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: contain;
}

.crypto-info {
  flex: 1;
}

.crypto-name {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 2px;
}

.crypto-symbol {
  font-size: 11px;
  color: #9ca3af;
}

.crypto-price {
  margin-bottom: 12px;
}

.crypto-price .price {
  font-size: 16px;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 4px;
}

.crypto-price .change {
  font-size: 12px;
  font-weight: 600;
}

.crypto-price .change.up {
  color: #4ade80;
}

.crypto-price .change.down {
  color: #ef4444;
}

.btn-buy {
  width: 100%;
  padding: 10px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-buy:hover {
  transform: scale(1.02);
  box-shadow: 0 8px 16px rgba(102, 126, 234, 0.3);
}

/* Transactions Section */
.transactions-card {
  background: white;
  border-radius: 16px;
  padding: 30px;
  margin-bottom: 40px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.transactions-card .card-header {
  border-bottom: 2px solid #e5e7eb;
}

.transaction-count {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.table-wrapper {
  overflow-x: auto;
}

.transactions-table {
  width: 100%;
  border-collapse: collapse;
}

.transactions-table thead th {
  padding: 16px;
  text-align: left;
  font-size: 12px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
}

.transactions-table tbody tr {
  border-bottom: 1px solid #e5e7eb;
  transition: all 0.3s ease;
}

.transactions-table tbody tr:hover {
  background: #f9fafb;
}

.transactions-table tbody td {
  padding: 16px;
  font-size: 14px;
  color: #1f2937;
}

.badge-tx {
  display: inline-block;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
}

.badge-tx.achat {
  background: #dcfce7;
  color: #15803d;
}

.badge-tx.vente {
  background: #fee2e2;
  color: #b91c1c;
}

.col-date {
  color: #6b7280;
  font-size: 13px;
}

/* Modal */
/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
  padding: 20px;
}

.modal-box {
  background: white;
  border-radius: 20px;
  max-width: 420px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  overflow: hidden;
}

.modal-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 25px;
  border-bottom: 1px solid #e5e7eb;
  background: #f9fafb;
}

.modal-title {
  font-size: 18px;
  font-weight: 700;
  color: #1f2937;
}

.crypto-name-modal {
  color: #667eea;
  font-weight: 800;
}

.modal-close {
  background: none;
  border: none;
  color: #6b7280;
  font-size: 20px;
  cursor: pointer;
  transition: color 0.3s ease;
}

.modal-close:hover {
  color: #1f2937;
}

.modal-content {
  padding: 25px;
}

.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-size: 12px;
  color: #1f2937;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 8px;
  font-weight: 600;
}

.form-input,
.select-field {
  width: 100%;
  padding: 12px 16px;
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  color: #1f2937;
  font-size: 14px;
  transition: all 0.3s ease;
  font-family: inherit;
}

.form-input:focus,
.select-field:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-input::placeholder {
  color: #9ca3af;
}

.form-info {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 16px;
  border-radius: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  font-weight: 600;
}

.info-label {
  font-size: 12px;
  color: rgba(255, 255, 255, 0.8);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  font-size: 18px;
  font-weight: 700;
  color: white;
}

.modal-footer {
  display: flex;
  gap: 12px;
  padding: 20px 25px;
  background: #f9fafb;
  border-top: 1px solid #e5e7eb;
}

.btn-cancel,
.btn-execute {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-cancel {
  background: #e5e7eb;
  color: #1f2937;
}

.btn-cancel:hover {
  background: #d1d5db;
}

.btn-execute {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.btn-execute:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
}
/* Responsive */
@media (max-width: 1024px) {
  .hero-content {
    flex-direction: column;
    align-items: flex-start;
  }

  .stats-section {
    grid-template-columns: repeat(2, 1fr);
  }

  .content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .dashboard-container {
    padding: 20px 15px;
  }

  .hero-title {
    font-size: 28px;
  }

  .hero-section {
    flex-direction: column;
    text-align: center;
    padding: 25px;
  }

  .hero-card {
    text-align: right;
    min-width: auto;
  }

  .stats-section {
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .stat-item {
    padding: 16px;
  }

  .stat-icon {
    width: 50px;
    height: 50px;
    font-size: 24px;
  }

  .transactions-table thead th,
  .transactions-table tbody td {
    padding: 12px;
    font-size: 12px;
  }

  .modal-box {
    max-width: 95%;
  }
}
</style>
