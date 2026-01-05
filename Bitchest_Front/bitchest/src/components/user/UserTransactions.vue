<template>
  <div class="user-transactions">
    <h1>Mes Transactions</h1>

    <!-- Filters -->
    <div class="filters">
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Rechercher une transaction..."
        class="search-input"
      />

      <select v-model="filterType" class="filter-select">
        <option value="">Tous les types</option>
        <option value="Achat">Achat</option>
        <option value="Vente">Vente</option>
        <option value="Transfert">Transfert</option>
      </select>

      <select v-model="sortBy" class="filter-select">
        <option value="date-desc">Plus récent</option>
        <option value="date-asc">Plus ancien</option>
        <option value="amount-desc">Montant (décroissant)</option>
        <option value="amount-asc">Montant (croissant)</option>
      </select>
    </div>

    <!-- Stats -->
    <div class="transaction-stats">
      <div class="stat">
        <span class="stat-label">Total des Achats</span>
        <span class="stat-value buy">{{ totalBuys.toFixed(2) }} €</span>
      </div>
      <div class="stat">
        <span class="stat-label">Total des Ventes</span>
        <span class="stat-value sell">{{ totalSells.toFixed(2) }} €</span>
      </div>
      <div class="stat">
        <span class="stat-label">Nombre de Transactions</span>
        <span class="stat-value">{{ filteredTransactions.length }}</span>
      </div>
    </div>

    <!-- Transactions List -->
    <div class="transactions-section">
      <div v-if="loading" class="empty-state">
        <p>Chargement des transactions...</p>
      </div>
      <div v-else-if="filteredTransactions.length === 0" class="empty-state">
        <p>Aucune transaction trouvée</p>
      </div>

      <div v-else class="transactions-container">
        <div
          v-for="(month, index) in groupedTransactions"
          :key="index"
          class="month-group"
        >
          <div class="month-header">{{ month.label }}</div>

          <div
            v-for="tx in month.transactions"
            :key="tx.id"
            class="transaction-card"
          >
            <div class="transaction-left">
              <div class="transaction-icon" :class="tx.type">
                {{ getTypeIcon(tx.type) }}
              </div>
              <div class="transaction-info">
                <h3>{{ tx.crypto_name }}</h3>
                <p class="transaction-type" :class="tx.type">{{ tx.type }}</p>
                <span class="transaction-date">{{ formatDate(tx.date) }}</span>
              </div>
            </div>

            <div class="transaction-right">
              <div class="transaction-amount">
                <span class="amount" :class="tx.type">
                  {{ tx.type === "Achat" ? "-" : "+" }}{{ tx.quantity }}
                  {{ tx.symbol }}
                </span>
              </div>
              <div class="transaction-value">
                <span class="value">{{ tx.total_value.toFixed(2) }} €</span>
              </div>
              <div class="transaction-status" :class="tx.status">
                {{ tx.status }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Export -->
    <div class="export-section">
      <button @click="exportTransactions" class="btn btn-secondary">
        📥 Exporter en CSV
      </button>
    </div>
  </div>
</template>

<script>
import dataService from "@/services/dataService";
import authService from "@/services/authService";

export default {
  name: "UserTransactions",
  data() {
    return {
      searchQuery: "",
      filterType: "",
      sortBy: "date-desc",
      transactions: [],
      currentUser: null,
      loading: false,
    };
  },
  async mounted() {
    this.currentUser = authService.getCurrentUser();
    await this.loadUserTransactions();
  },
  computed: {
    filteredTransactions() {
      let filtered = this.transactions.filter((tx) => {
        const matchesSearch =
          tx.crypto_name
            .toLowerCase()
            .includes(this.searchQuery.toLowerCase()) ||
          tx.symbol.toLowerCase().includes(this.searchQuery.toLowerCase());

        const matchesType = !this.filterType || tx.type === this.filterType;

        return matchesSearch && matchesType;
      });

      // Sort
      filtered.sort((a, b) => {
        switch (this.sortBy) {
          case "date-asc":
            return new Date(a.date) - new Date(b.date);
          case "amount-desc":
            return b.total_value - a.total_value;
          case "amount-asc":
            return a.total_value - b.total_value;
          case "date-desc":
          default:
            return new Date(b.date) - new Date(a.date);
        }
      });

      return filtered;
    },

    groupedTransactions() {
      const grouped = {};

      this.filteredTransactions.forEach((tx) => {
        const date = new Date(tx.date);
        const monthKey = date.toLocaleDateString("fr-FR", {
          month: "long",
          year: "numeric",
        });

        if (!grouped[monthKey]) {
          grouped[monthKey] = {
            label: monthKey.charAt(0).toUpperCase() + monthKey.slice(1),
            transactions: [],
          };
        }

        grouped[monthKey].transactions.push(tx);
      });

      return Object.values(grouped);
    },

    totalBuys() {
      return this.filteredTransactions
        .filter((tx) => tx.type === "Achat")
        .reduce((sum, tx) => sum + tx.total_value, 0);
    },

    totalSells() {
      return this.filteredTransactions
        .filter((tx) => tx.type === "Vente")
        .reduce((sum, tx) => sum + tx.total_value, 0);
    },
  },

  methods: {
    async loadUserTransactions() {
      this.loading = true;
      try {
        const transactions = await dataService.getUserTransactions();
        this.transactions = (transactions || []).map((tx) => ({
          id: tx.id,
          type: tx.type || "Achat",
          crypto_id: tx.crypto_id,
          crypto_name: tx.crypto_name || "Inconnu",
          symbol: tx.symbol || "",
          quantity: parseFloat(tx.quantity) || 0,
          price: parseFloat(tx.price) || 0,
          price_per_unit: parseFloat(tx.price) || 0,
          total_value:
            parseFloat(tx.total_value) ||
            parseFloat(tx.quantity) * parseFloat(tx.price) ||
            0,
          date: new Date(tx.date),
          status: tx.status || "Complété",
        }));
      } catch (error) {
        console.error("Erreur lors du chargement des transactions:", error);
        this.transactions = [];
      } finally {
        this.loading = false;
      }
    },

    formatDate(date) {
      if (!date) return "";
      const d = date instanceof Date ? date : new Date(date);
      if (isNaN(d.getTime())) return "";
      return new Intl.DateTimeFormat("fr-FR", {
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      }).format(d);
    },

    getTypeIcon(type) {
      switch (type) {
        case "Achat":
          return "📥";
        case "Vente":
          return "📤";
        case "Transfert":
          return "↔️";
        default:
          return "📊";
      }
    },

    exportTransactions() {
      const headers = [
        "Date",
        "Type",
        "Cryptomonnaie",
        "Quantité",
        "Prix Unitaire",
        "Valeur Totale",
        "Statut",
      ];
      const data = this.filteredTransactions.map((tx) => [
        this.formatDate(tx.date),
        tx.type,
        tx.crypto_name,
        tx.quantity,
        tx.price_per_unit,
        tx.total_value,
        tx.status,
      ]);

      let csvContent = headers.join(",") + "\n";
      data.forEach((row) => {
        csvContent += row.join(",") + "\n";
      });

      const link = document.createElement("a");
      link.href =
        "data:text/csv;charset=utf-8," + encodeURIComponent(csvContent);
      link.download = "transactions.csv";
      link.click();

      alert("Transactions exportées avec succès !");
    },
  },
};
</script>

<style scoped>
.user-transactions {
  animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

h1 {
  margin-bottom: 2rem;
  color: #333;
}

/* Filters */
.filters {
  display: flex;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.search-input,
.filter-select {
  padding: 0.75rem 1rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.search-input {
  flex: 1;
  min-width: 200px;
}

.filter-select {
  min-width: 150px;
}

.search-input:focus,
.filter-select:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Stats */
.transaction-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat {
  background: white;
  border-radius: 8px;
  padding: 1.5rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
  text-align: center;
}

.stat-label {
  display: block;
  font-size: 0.9rem;
  color: #6b7280;
  text-transform: uppercase;
  font-weight: 600;
  margin-bottom: 0.5rem;
}

.stat-value {
  display: block;
  font-size: 1.8rem;
  font-weight: bold;
  color: #1f2937;
}

.stat-value.buy {
  color: #ef4444;
}

.stat-value.sell {
  color: #22c55e;
}

/* Transactions Section */
.transactions-section {
  margin-bottom: 2rem;
}

.empty-state {
  background: white;
  border-radius: 12px;
  padding: 3rem 2rem;
  text-align: center;
  color: #6b7280;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.transactions-container {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

.month-group {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.month-header {
  background-color: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
  padding: 1rem 1.5rem;
  font-weight: 600;
  color: #1f2937;
  text-transform: uppercase;
  font-size: 0.9rem;
  border-bottom: 2px solid #e5e7eb;
}

.transaction-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #eee;
  transition: all 0.3s ease;
}

.transaction-card:last-child {
  border-bottom: none;
}

.transaction-card:hover {
  background-color: #f9f9f9;
}

.transaction-left {
  display: flex;
  gap: 1rem;
  flex: 1;
  align-items: center;
}

.transaction-icon {
  font-size: 2rem;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background-color: #f0f0f0;
}

.transaction-icon.Achat {
  background: linear-gradient(135deg, #fee2e215 0%, #f5576c15 100%);
  color: #ef4444;
}

.transaction-icon.Vente {
  background: linear-gradient(135deg, #dcfce715 0%, #4ade8015 100%);
  color: #22c55e;
}

.transaction-icon.Transfert {
  background: linear-gradient(135deg, #e0e7ff15 0%, #667eea15 100%);
  color: #667eea;
}

.transaction-info h3 {
  margin: 0 0 0.3rem 0;
  color: #1f2937;
  font-size: 1.1rem;
}

.transaction-info p {
  margin: 0.3rem 0;
  font-size: 0.9rem;
  color: #6b7280;
}

.transaction-type {
  display: inline-block;
  padding: 0.2rem 0.6rem;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
}

.transaction-type.Achat {
  background-color: #fee2e2;
  color: #b91c1c;
}

.transaction-type.Vente {
  background-color: #dcfce7;
  color: #15803d;
}

.transaction-type.Transfert {
  background-color: #e0e7ff;
  color: #4f46e5;
}

.transaction-date {
  font-size: 0.8rem;
  color: #6b7280;
}
transaction-date {
  font-size: 0.8rem;
  color: #999;
}

.transaction-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.5rem;
  min-width: 150px;
}

.transaction-amount span {
  font-weight: 600;
  font-size: 1.1rem;
}

.amount.Achat {
  color: #ef4444;
}

.amount.Vente {
  color: #22c55e;
}

.amount.Transfert {
  color: #667eea;
}

.transaction-value {
  font-weight: 600;
  color: #333;
}

.transaction-status {
  display: inline-block;
  padding: 0.3rem 0.8rem;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
}

.transaction-status.Complétée {
  background-color: #dcfce7;
  color: #15803d;
}

.transaction-status.En\ cours {
  background-color: #fef3c7;
  color: #b45309;
}

/* Export */
.export-section {
  text-align: center;
  padding: 2rem;
}

.btn {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 500;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-secondary {
  background-color: #f0f0f0;
  color: #333;
  border: 1px solid #ddd;
}

.btn-secondary:hover {
  background-color: #e0e0e0;
}

@media (max-width: 768px) {
  .filters {
    flex-direction: column;
  }

  .search-input,
  .filter-select {
    width: 100%;
  }

  .transaction-card {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }

  .transaction-right {
    width: 100%;
    align-items: flex-start;
  }

  .transaction-stats {
    grid-template-columns: 1fr;
  }
}
</style>
