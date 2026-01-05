<template>
  <div class="admin-dashboard">
    <!-- Header avec titre -->
    <div class="dashboard-header">
      <div>
        <h1>Dashboard Administrateur</h1>
        <p>Vue d'ensemble de la plateforme</p>
      </div>
      <div class="header-buttons">
        <button class="btn btn-light" @click="exportData">
          📊 Télécharger
        </button>
        <button class="btn btn-blue" @click="refreshData">🔄 Rafraîchir</button>
        <button class="btn btn-green" @click="openAddModal">➕ Ajouter</button>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">👥</span>
          <span class="stat-label">Clients Totaux</span>
        </div>
        <p class="stat-value">{{ stats.totalUsers }}</p>
        <p class="stat-change positive">↑ 12% ce mois</p>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">💵</span>
          <span class="stat-label">Volume Total</span>
        </div>
        <p class="stat-value stat-green">{{ stats.totalVolume }}</p>
        <p class="stat-change positive">↑ 8.5% ce mois</p>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">💎</span>
          <span class="stat-label">Cryptos Disponibles</span>
        </div>
        <p class="stat-value stat-blue">{{ stats.totalCryptos }}</p>
        <p class="stat-change">{{ stats.activeCryptos }} actifs</p>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">📈</span>
          <span class="stat-label">Transactions</span>
        </div>
        <p class="stat-value">{{ stats.totalTransactions }}</p>
        <p class="stat-change">{{ stats.pendingTransactions }} en attente</p>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">💰</span>
          <span class="stat-label">Revenus</span>
        </div>
        <p class="stat-value">{{ stats.totalRevenue }}</p>
        <p class="stat-change positive">↑ 15.3% ce mois</p>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <span class="stat-icon">🎁</span>
          <span class="stat-label">Utilisateurs Actifs</span>
        </div>
        <p class="stat-value">{{ stats.activeUsers }}</p>
        <p class="stat-change">{{ stats.onlineUsers }} en ligne</p>
      </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-grid">
      <!-- Bar Chart -->
      <div class="card">
        <h3>Top Cryptos par Volume</h3>
        <div class="chart-container">
          <canvas ref="volumeChart"></canvas>
        </div>
      </div>

      <!-- Donut Chart -->
      <div class="card">
        <h3>Répartition des Volumes</h3>
        <div class="chart-container">
          <canvas ref="distributionChart"></canvas>
        </div>
      </div>

      <!-- Line Chart -->
      <div class="card">
        <h3>Évolution des Transactions</h3>
        <div class="chart-container">
          <canvas ref="transactionChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Top Cryptos Table -->
    <div class="card">
      <div class="card-header">
        <h3>🏆 Toutes les Cryptos ({{ allCryptos.length }})</h3>
        <button class="btn-text" @click="toggleCryptoView">
          {{ showAllCryptos ? "Voir moins" : "Voir tout" }} →
        </button>
      </div>
      <div class="table-container">
        <table class="data-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Nom</th>
              <th>Prix Actuel</th>
              <th>24h Change</th>
              <th>Market Cap</th>
              <th>Volume</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(crypto, index) in displayedCryptos"
              :key="crypto.id"
              class="crypto-row"
            >
              <td class="rank">#{{ index + 1 }}</td>
              <td class="crypto-name">
                <img
                  :src="crypto.logo"
                  :alt="crypto.name"
                  class="crypto-logo"
                />
                <div>
                  <strong>{{ crypto.name }}</strong>
                  <span class="symbol">{{ crypto.symbol }}</span>
                </div>
              </td>
              <td class="price">{{ formatPrice(crypto.currentPrice) }}</td>
              <td
                :class="
                  crypto.change24h > 0 ? 'change-positive' : 'change-negative'
                "
              >
                {{ crypto.change24h > 0 ? "↑" : "↓" }}
                {{ Math.abs(crypto.change24h) }}%
              </td>
              <td class="market-cap">{{ crypto.marketCap }}</td>
              <td class="volume">
                {{ (Math.random() * 1000000).toFixed(2) }} €
              </td>
              <td>
                <span class="status-badge" :class="crypto.status">{{
                  crypto.status
                }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
      <div class="card-header">
        <h3>📝 Dernières Transactions ({{ allTransactions.length }})</h3>
        <button class="btn-text" @click="toggleTransactionView">
          {{ showAllTransactions ? "Voir moins" : "Voir tout" }} →
        </button>
      </div>
      <div class="transactions-list">
        <div
          v-for="tx in displayedTransactions"
          :key="tx.id"
          class="transaction-item"
        >
          <div class="tx-icon" :class="tx.type">{{ tx.icon }}</div>
          <div class="tx-info">
            <span class="tx-type" :class="tx.type">{{ tx.type }}</span>
            <span class="tx-name">{{ tx.cryptoName }} - {{ tx.quantity }}</span>
          </div>
          <div class="tx-details">
            <span class="tx-amount">{{ tx.amount }} €</span>
            <span class="tx-date">{{ formatDate(tx.date) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Add Modal -->
    <div v-if="showAddModal" class="modal-overlay" @click="closeAddModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h2>Ajouter une Nouvelle Cryptomonnaie</h2>
          <button class="modal-close" @click="closeAddModal">×</button>
        </div>
        <div class="modal-body">
          <input
            v-model="newCrypto.name"
            type="text"
            placeholder="Nom"
            class="form-input"
          />
          <input
            v-model="newCrypto.symbol"
            type="text"
            placeholder="Symbole"
            class="form-input"
          />
          <input
            v-model="newCrypto.currentPrice"
            type="number"
            placeholder="Prix"
            class="form-input"
          />
          <input
            v-model="newCrypto.logo"
            type="text"
            placeholder="URL du logo"
            class="form-input"
          />
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" @click="closeAddModal">Annuler</button>
          <button class="btn btn-green" @click="saveCrypto">Ajouter</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import Chart from "chart.js/auto";
import cryptoDataService from "@/services/cryptoDataService";
import dataService from "@/services/dataService";
import clientRequestService from "@/services/clientRequestService";

export default {
  name: "AdminDashboard",
  data() {
    return {
      stats: {
        totalUsers: 0,
        totalCryptos: 0,
        activeCryptos: 0,
        totalVolume: "0 €",
        totalTransactions: 0,
        pendingTransactions: 0,
        totalRevenue: "0 €",
        activeUsers: 0,
        onlineUsers: 0,
      },
      allCryptos: [],
      displayedCryptos: [],
      allTransactions: [],
      displayedTransactions: [],
      showAllCryptos: false,
      showAllTransactions: false,
      showAddModal: false,
      newCrypto: {
        name: "",
        symbol: "",
        currentPrice: 0,
        logo: "",
      },
      charts: {
        volume: null,
        distribution: null,
        transaction: null,
      },
    };
  },
  async mounted() {
    await this.loadData();
    this.initCharts();
  },
  beforeUnmount() {
    // Destroy charts before unmounting
    Object.values(this.charts).forEach((chart) => {
      if (chart) chart.destroy();
    });
  },
  methods: {
    async loadData() {
      try {
        // Load cryptocurrencies (public)
        this.allCryptos = await cryptoDataService.getAllCryptocurrencies();
        this.displayedCryptos = this.allCryptos.slice(0, 5);

        // Admin stats
        const adminStats = await dataService.getStats();
        if (adminStats) {
          this.stats.totalUsers = adminStats.users?.total || 0;
          this.stats.activeUsers = adminStats.users?.clients || 0;
          this.stats.onlineUsers = Math.floor(
            (adminStats.users?.total || 0) * 0.4
          );
          this.stats.totalCryptos = adminStats.cryptos?.total || 0;
          this.stats.activeCryptos = adminStats.cryptos?.in_stock || 0;
          this.stats.totalTransactions = adminStats.transactions?.total || 0;
          this.stats.pendingTransactions =
            adminStats.client_requests?.pending || 0;

          const totalVolume =
            (adminStats.transactions?.buy_volume || 0) +
            (adminStats.transactions?.sell_volume || 0);
          this.stats.totalVolume = `${totalVolume.toFixed(2)} €`;
          this.stats.totalRevenue = `${(totalVolume * 0.01).toFixed(2)} €`;
        }

        // Client requests for list/transactions
        const allRequests = await clientRequestService.getAllRequests();
        this.generateTransactions(allRequests || []);
      } catch (error) {
        console.error("Erreur lors du chargement des données:", error);
      }
    },

    generateTransactions(allRequests) {
      const types = {
        pending: { type: "En attente", icon: "⏳", class: "Achat" },
        approved: { type: "Approuvée", icon: "✅", class: "Vente" },
        rejected: { type: "Rejetée", icon: "❌", class: "Transfert" },
      };

      this.allTransactions = allRequests
        .map((request) => {
          const statusKey = request.status || "pending";
          const typeInfo = types[statusKey] || types.pending;
          return {
            id: request.id,
            type: typeInfo.type,
            icon: typeInfo.icon,
            cryptoName: request.email || request.name || "N/A",
            quantity: request.user_id || "N/A",
            amount: statusKey === "approved" ? "Compte créé" : "En attente",
            date: new Date(
              request.created_at || request.updated_at || Date.now()
            ),
            class: typeInfo.class,
          };
        })
        .sort((a, b) => b.date - a.date)
        .slice(0, 20);

      this.displayedTransactions = this.allTransactions.slice(0, 5);
    },

    initCharts() {
      this.$nextTick(() => {
        this.createVolumeChart();
        this.createDistributionChart();
        this.createTransactionChart();
      });
    },

    createVolumeChart() {
      const ctx = this.$refs.volumeChart;
      if (!ctx) return;

      const topCryptos = this.allCryptos.slice(0, 6);
      const labels = topCryptos.map((c) => c.symbol);
      const data = topCryptos.map(() => Math.floor(Math.random() * 100000));

      if (this.charts.volume) this.charts.volume.destroy();

      this.charts.volume = new Chart(ctx, {
        type: "bar",
        data: {
          labels,
          datasets: [
            {
              label: "Volume (€)",
              data,
              backgroundColor: [
                "#01ff19",
                "#0066ff",
                "#ff6b6b",
                "#ffa500",
                "#9c27b0",
                "#00bcd4",
              ],
              borderRadius: 6,
              borderSkipped: false,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              display: false,
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                callback: (value) => `${(value / 1000).toFixed(0)}k€`,
              },
            },
          },
        },
      });
    },

    createDistributionChart() {
      const ctx = this.$refs.distributionChart;
      if (!ctx) return;

      const topCryptos = this.allCryptos.slice(0, 5);
      const labels = topCryptos.map((c) => c.symbol);
      const data = topCryptos.map(() => Math.floor(Math.random() * 100));

      if (this.charts.distribution) this.charts.distribution.destroy();

      this.charts.distribution = new Chart(ctx, {
        type: "doughnut",
        data: {
          labels,
          datasets: [
            {
              data,
              backgroundColor: [
                "#01ff19",
                "#0066ff",
                "#ff6b6b",
                "#ffa500",
                "#9c27b0",
              ],
              borderColor: "white",
              borderWidth: 2,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              position: "bottom",
            },
          },
        },
      });
    },

    createTransactionChart() {
      const ctx = this.$refs.transactionChart;
      if (!ctx) return;

      const days = Array.from({ length: 7 }, (_, i) => {
        const d = new Date();
        d.setDate(d.getDate() - (6 - i));
        return d.toLocaleDateString("fr-FR", { weekday: "short" });
      });

      const data = days.map(() => Math.floor(Math.random() * 100));

      if (this.charts.transaction) this.charts.transaction.destroy();

      this.charts.transaction = new Chart(ctx, {
        type: "line",
        data: {
          labels: days,
          datasets: [
            {
              label: "Transactions",
              data,
              borderColor: "#01ff19",
              backgroundColor: "rgba(1, 255, 25, 0.1)",
              tension: 0.4,
              fill: true,
              pointBackgroundColor: "#01ff19",
              pointBorderColor: "white",
              pointBorderWidth: 2,
              pointRadius: 5,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              display: false,
            },
          },
          scales: {
            y: {
              beginAtZero: true,
            },
          },
        },
      });
    },

    toggleCryptoView() {
      this.showAllCryptos = !this.showAllCryptos;
      this.displayedCryptos = this.showAllCryptos
        ? this.allCryptos
        : this.allCryptos.slice(0, 5);
    },

    toggleTransactionView() {
      this.showAllTransactions = !this.showAllTransactions;
      this.displayedTransactions = this.showAllTransactions
        ? this.allTransactions
        : this.allTransactions.slice(0, 5);
    },

    exportData() {
      const csv = this.generateCSV();
      const blob = new Blob([csv], { type: "text/csv" });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `dashboard_${new Date().toISOString().split("T")[0]}.csv`;
      a.click();
      window.URL.revokeObjectURL(url);
      alert("Données exportées avec succès!");
    },

    generateCSV() {
      const headers = ["Nom", "Symbole", "Prix", "Change 24h", "Market Cap"];
      const rows = this.allCryptos.map((c) => [
        c.name,
        c.symbol,
        c.currentPrice,
        c.change24h + "%",
        c.marketCap,
      ]);
      const csv = [headers, ...rows].map((row) => row.join(",")).join("\n");
      return csv;
    },

    refreshData() {
      this.loadData();
      this.initCharts();
      alert("Données rafraîchies!");
    },

    openAddModal() {
      this.showAddModal = true;
    },

    closeAddModal() {
      this.showAddModal = false;
      this.newCrypto = { name: "", symbol: "", currentPrice: 0, logo: "" };
    },

    saveCrypto() {
      if (!this.newCrypto.name || !this.newCrypto.symbol) {
        alert("Veuillez remplir tous les champs!");
        return;
      }
      cryptoDataService.addCryptocurrency({
        name: this.newCrypto.name,
        symbol: this.newCrypto.symbol,
        currentPrice: this.newCrypto.currentPrice,
        logo: this.newCrypto.logo || "https://via.placeholder.com/32",
        change24h: 0,
        marketCap: "0",
        status: "Inactive",
        priceHistory: [],
      });
      alert("Cryptomonnaie ajoutée avec succès!");
      this.closeAddModal();
      this.loadData();
      this.initCharts();
    },

    formatDate(date) {
      const now = new Date();
      const diff = now - date;
      const hours = Math.floor(diff / 3600000);
      const days = Math.floor(diff / 86400000);

      if (hours < 1) return "À l'instant";
      if (hours < 24) return `Il y a ${hours}h`;
      if (days < 7) return `Il y a ${days}j`;

      return date.toLocaleDateString("fr-FR");
    },

    formatPrice(price) {
      if (typeof price === "number") {
        return `${price.toFixed(2)} €`;
      }
      return price;
    },
  },
};
</script>

<style scoped>
.admin-dashboard {
  padding: 2rem;
  background: #f8f9fa;
  min-height: 100vh;
}

/* Header */
.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 2rem;
}

.dashboard-header h1 {
  margin: 0 0 0.5rem 0;
  font-size: 28px;
  color: #333;
}

.dashboard-header p {
  margin: 0;
  color: #999;
  font-size: 14px;
}

.header-buttons {
  display: flex;
  gap: 1rem;
}

.btn {
  padding: 0.6rem 1.2rem;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.3s ease;
}

.btn-light {
  background: #f0f0f0;
  color: #333;
}

.btn-blue {
  background: #0066ff;
  color: white;
}

.btn-green {
  background: #01ff19;
  color: black;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  border-left: 4px solid #01ff19;
  transition: all 0.3s ease;
}

.stat-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
}

.stat-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
}

.stat-icon {
  font-size: 1.8rem;
}

.stat-label {
  font-size: 0.85rem;
  color: #999;
  font-weight: 500;
}

.stat-value {
  font-size: 1.8rem;
  font-weight: 700;
  color: #333;
  margin: 0.5rem 0 0 0;
}

.stat-green {
  color: #01ff19;
}

.stat-blue {
  color: #0066ff;
}

.stat-change {
  font-size: 12px;
  color: #999;
  margin: 0.5rem 0 0 0;
}

.stat-change.positive {
  color: #01ff19;
  font-weight: 600;
}

/* Charts Grid */
.charts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.card {
  background: white;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card h3 {
  margin: 0 0 1.5rem 0;
  font-size: 16px;
  color: #333;
  font-weight: 600;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.card-header h3 {
  margin: 0;
}

.btn-text {
  background: none;
  border: none;
  color: #0066ff;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  transition: color 0.3s ease;
}

.btn-text:hover {
  color: #0052cc;
}

.chart-container {
  position: relative;
  height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Table */
.table-container {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.data-table thead {
  background: #f9f9f9;
  border-bottom: 2px solid #eee;
}

.data-table thead th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: #666;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.crypto-row {
  border-bottom: 1px solid #eee;
  transition: background 0.3s ease;
}

.crypto-row:hover {
  background: #f9f9f9;
}

.crypto-row td {
  padding: 1rem;
}

.rank {
  color: #999;
  font-weight: 600;
  width: 50px;
}

.crypto-name {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.crypto-logo {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
}

.crypto-name div {
  display: flex;
  flex-direction: column;
}

.crypto-name strong {
  color: #333;
}

.symbol {
  font-size: 12px;
  color: #999;
  font-weight: 400;
}

.price {
  font-weight: 600;
  color: #333;
}

.change-positive {
  color: #01ff19;
  font-weight: 600;
}

.change-negative {
  color: #ff6b6b;
  font-weight: 600;
}

.market-cap {
  color: #666;
}

.volume {
  color: #0066ff;
  font-weight: 500;
}

.status-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.Active {
  background: rgba(1, 255, 25, 0.2);
  color: #01ff19;
}

.status-badge.Inactive {
  background: rgba(255, 107, 107, 0.2);
  color: #ff6b6b;
}

/* Transactions */
.transactions-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.transaction-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  border: 1px solid #eee;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.transaction-item:hover {
  background: #f9f9f9;
  border-color: #01ff19;
  box-shadow: 0 2px 8px rgba(1, 255, 25, 0.1);
}

.tx-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  background: #f0f0f0;
  flex-shrink: 0;
}

.tx-icon.Achat {
  background: rgba(220, 20, 60, 0.1);
}

.tx-icon.Vente {
  background: rgba(1, 255, 25, 0.1);
}

.tx-icon.Transfert {
  background: rgba(0, 102, 255, 0.1);
}

.tx-info {
  flex: 1;
}

.tx-type {
  display: inline-block;
  padding: 0.3rem 0.8rem;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  margin-right: 0.5rem;
}

.tx-type.Achat {
  background: rgba(220, 20, 60, 0.2);
  color: #dc143c;
}

.tx-type.Vente {
  background: rgba(1, 255, 25, 0.2);
  color: #01ff19;
}

.tx-type.Transfert {
  background: rgba(0, 102, 255, 0.2);
  color: #0066ff;
}

.tx-name {
  color: #666;
  font-size: 13px;
  display: block;
  margin-top: 0.3rem;
}

.tx-details {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.3rem;
}

.tx-amount {
  font-weight: 600;
  color: #333;
}

.tx-date {
  font-size: 12px;
  color: #999;
}

/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  border-radius: 8px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
  max-width: 500px;
  width: 90%;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #eee;
}

.modal-header h2 {
  margin: 0;
  font-size: 18px;
  color: #333;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  color: #999;
  cursor: pointer;
  padding: 0;
  width: 30px;
  height: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-close:hover {
  color: #333;
}

.modal-body {
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.form-input {
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 14px;
  font-family: inherit;
  transition: border-color 0.3s ease;
}

.form-input:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid #eee;
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

.modal-footer .btn {
  flex: 0;
}

@media (max-width: 768px) {
  .admin-dashboard {
    padding: 1rem;
  }

  .dashboard-header {
    flex-direction: column;
    gap: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .charts-grid {
    grid-template-columns: 1fr;
  }

  .header-buttons {
    width: 100%;
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }

  .card-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }

  .data-table {
    font-size: 12px;
  }

  .data-table thead th,
  .data-table td {
    padding: 0.75rem 0.5rem;
  }

  .modal-content {
    width: 95%;
  }
}
</style>
