<template>
  <div class="crypto-market-container">
    <!-- Header -->
    <div class="market-header">
      <div class="header-left">
        <h1>Cryptocurrency Market</h1>
        <p class="subtitle">Discover and invest in the top cryptocurrencies</p>
      </div>
      <div class="balance-card" v-if="userBalance !== null">
        <span class="balance-label">Your balance</span>
        <span class="balance-amount">{{ formatCurrency(userBalance) }}</span>
      </div>
    </div>

    <!-- Search and Filters -->
    <div class="filters-section">
      <div class="search-wrapper">
        <input
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="search by name or symbol..."
        />
      </div>
      <div class="filter-controls">
        <select v-model="sortBy" class="sort-select">
          <option value="name">Name</option>
          <option value="price">Price</option>
          <option value="change24h">Change 24h</option>
          <option value="marketCap">Market Cap</option>
        </select>
        <div class="view-toggle">
          <button
            class="view-btn"
            :class="{ active: viewMode === 'grid' }"
            @click="viewMode = 'grid'"
          >
            Grid
          </button>
          <button
            class="view-btn"
            :class="{ active: viewMode === 'list' }"
            @click="viewMode = 'list'"
          >
            List
          </button>
        </div>
        <button class="refresh-btn" @click="loadCryptos" :disabled="loading">
          🔄
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-container">
      <p>Chargement des cryptomonnaies...</p>
    </div>

    <!-- Grid View -->
    <div v-else-if="viewMode === 'grid'" class="crypto-grid">
      <div
        v-for="crypto in filteredAndSortedCryptos"
        :key="crypto.id"
        class="crypto-card"
      >
        <div class="card-header">
          <div class="crypto-info">
            <img :src="crypto.logo" :alt="crypto.name" class="crypto-logo" />
            <div>
              <h3 class="crypto-name">{{ crypto.name }}</h3>
              <p class="crypto-symbol">{{ crypto.symbol }}</p>
            </div>
          </div>
          <span
            class="change-badge"
            :class="crypto.change24h >= 0 ? 'positive' : 'negative'"
          >
            {{ crypto.change24h >= 0 ? "+" : ""
            }}{{ crypto.change24h.toFixed(2) }}%
          </span>
        </div>
        <div class="card-body">
          <div class="price-section">
            <span class="price-label">Current Price</span>
            <span class="price-value">{{
              formatCurrency(crypto.currentPrice)
            }}</span>
          </div>
          <div class="market-info">
            <div class="info-item">
              <span class="info-label">Market Cap</span>
              <span class="info-value">{{
                formatMarketCap(crypto.marketCap)
              }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">24h Volume</span>
              <span class="info-value">{{
                formatMarketCap(crypto.marketCap * 0.03)
              }}</span>
            </div>
          </div>
        </div>
        <div class="card-actions">
          <button class="btn-buy" @click="openBuyModal(crypto)">Buy</button>
          <button class="btn-details" @click="viewDetails(crypto.id)">
            Details
          </button>
        </div>
      </div>
    </div>

    <!-- List View -->
    <div v-else class="crypto-list">
      <table class="crypto-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Price</th>
            <th>Change 24h</th>
            <th>Market Cap</th>
            <th>Volume 24h</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="crypto in filteredAndSortedCryptos" :key="crypto.id">
            <td>
              <div class="crypto-cell">
                <img
                  :src="crypto.logo"
                  :alt="crypto.name"
                  class="crypto-logo-small"
                />
                <div>
                  <span class="crypto-name">{{ crypto.name }}</span>
                  <span class="crypto-symbol">{{ crypto.symbol }}</span>
                </div>
              </div>
            </td>
            <td class="price-cell">
              {{ formatCurrency(crypto.currentPrice) }}
            </td>
            <td>
              <span
                class="change-badge"
                :class="crypto.change24h >= 0 ? 'positive' : 'negative'"
              >
                {{ crypto.change24h >= 0 ? "+" : ""
                }}{{ crypto.change24h.toFixed(2) }}%
              </span>
            </td>
            <td>{{ formatMarketCap(crypto.marketCap) }}</td>
            <td>{{ formatMarketCap(crypto.marketCap * 0.03) }}</td>
            <td>
              <div class="action-buttons">
                <button class="btn-buy-small" @click="openBuyModal(crypto)">
                  Buy
                </button>
                <button
                  class="btn-details-small"
                  @click="viewDetails(crypto.id)"
                >
                  Details
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Buy Modal -->
    <div v-if="showBuyModal" class="modal-overlay" @click="closeBuyModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>Acheter {{ selectedCrypto?.name }}</h3>
          <button class="modal-close" @click="closeBuyModal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Montant en EUR</label>
            <input
              v-model.number="buyAmount"
              type="number"
              step="0.01"
              min="0.01"
              class="form-input"
              placeholder="0.00"
            />
          </div>
          <div v-if="selectedCrypto" class="calculation-info">
            <p>
              Vous recevrez environ:
              <strong>
                {{
                  calculateQuantity(
                    buyAmount,
                    selectedCrypto.currentPrice
                  ).toFixed(8)
                }}
                {{ selectedCrypto.symbol }}
              </strong>
            </p>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-secondary" @click="closeBuyModal">Annuler</button>
          <button
            class="btn-primary"
            @click="executeBuy"
            :disabled="!buyAmount || buyAmount <= 0"
          >
            Confirmer l'achat
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from "vue";
import { useRouter } from "vue-router";
import cryptoDataService from "@/services/cryptoDataService";
import dataService from "@/services/dataService";

export default {
  name: "CryptocurrencyMarket",
  setup() {
    const router = useRouter();
    const cryptos = ref([]);
    const loading = ref(false);
    const searchQuery = ref("");
    const sortBy = ref("name");
    const viewMode = ref("grid");
    const showBuyModal = ref(false);
    const selectedCrypto = ref(null);
    const buyAmount = ref(0);
    const userBalance = ref(null);

    const loadCryptos = async () => {
      loading.value = true;
      try {
        cryptos.value = await cryptoDataService.getAllCryptocurrencies();
      } catch (error) {
        console.error("Error loading cryptos:", error);
      } finally {
        loading.value = false;
      }
    };

    const loadUserBalance = async () => {
      try {
        const wallet = await dataService.getUserWallet();
        userBalance.value =
          wallet?.cashBalance ||
          wallet?.cash_balance ||
          wallet?.wallet?.balance ||
          0;
      } catch (error) {
        console.error("Error loading balance:", error);
      }
    };

    const filteredAndSortedCryptos = computed(() => {
      let filtered = cryptos.value;

      // Filter by search query
      if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(
          (c) =>
            c.name.toLowerCase().includes(query) ||
            c.symbol.toLowerCase().includes(query)
        );
      }

      // Sort
      filtered = [...filtered].sort((a, b) => {
        switch (sortBy.value) {
          case "price":
            return b.currentPrice - a.currentPrice;
          case "change24h":
            return b.change24h - a.change24h;
          case "marketCap":
            return (b.marketCap || 0) - (a.marketCap || 0);
          case "name":
          default:
            return a.name.localeCompare(b.name);
        }
      });

      return filtered;
    });

    const formatCurrency = (value) => {
      return new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency: "EUR",
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }).format(value);
    };

    const formatMarketCap = (value) => {
      if (!value) return "0 €";
      if (value >= 1e12) return (value / 1e12).toFixed(2) + "T €";
      if (value >= 1e9) return (value / 1e9).toFixed(2) + "B €";
      if (value >= 1e6) return (value / 1e6).toFixed(2) + "M €";
      return new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency: "EUR",
        maximumFractionDigits: 0,
      }).format(value);
    };

    const calculateQuantity = (amount, price) => {
      if (!price || price <= 0) return 0;
      return amount / price;
    };

    const viewDetails = (cryptoId) => {
      router.push(`/user/crypto/${cryptoId}`);
    };

    const openBuyModal = (crypto) => {
      selectedCrypto.value = crypto;
      buyAmount.value = 0;
      showBuyModal.value = true;
    };

    const closeBuyModal = () => {
      showBuyModal.value = false;
      selectedCrypto.value = null;
      buyAmount.value = 0;
    };

    const executeBuy = async () => {
      if (!selectedCrypto.value || !buyAmount.value || buyAmount.value <= 0) {
        return;
      }

      try {
        await dataService.buyCrypto(selectedCrypto.value.id, buyAmount.value);
        alert("✅ Achat effectué avec succès !");
        closeBuyModal();
        await loadUserBalance();
        // Optionnel: recharger les cryptos pour mettre à jour les prix
        await loadCryptos();
      } catch (error) {
        const message =
          error?.response?.data?.message || "Erreur lors de l'achat";
        alert(`❌ ${message}`);
      }
    };

    onMounted(async () => {
      await Promise.all([loadCryptos(), loadUserBalance()]);
    });

    return {
      cryptos,
      loading,
      searchQuery,
      sortBy,
      viewMode,
      showBuyModal,
      selectedCrypto,
      buyAmount,
      userBalance,
      filteredAndSortedCryptos,
      loadCryptos,
      formatCurrency,
      formatMarketCap,
      calculateQuantity,
      viewDetails,
      openBuyModal,
      closeBuyModal,
      executeBuy,
    };
  },
};
</script>

<style scoped>
.crypto-market-container {
  padding: 2rem;
  max-width: 1400px;
  margin: 0 auto;
}

.market-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 2rem;
}

.header-left h1 {
  margin: 0 0 0.5rem 0;
  font-size: 2rem;
  color: #1a1a2e;
}

.subtitle {
  margin: 0;
  color: #666;
  font-size: 1rem;
}

.balance-card {
  background: linear-gradient(135deg, #01ff19 0%, #00cc14 100%);
  color: white;
  padding: 1rem 1.5rem;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  box-shadow: 0 4px 12px rgba(1, 255, 25, 0.3);
}

.balance-label {
  font-size: 0.85rem;
  opacity: 0.9;
}

.balance-amount {
  font-size: 1.5rem;
  font-weight: bold;
}

.filters-section {
  display: flex;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.search-wrapper {
  flex: 1;
  min-width: 250px;
}

.search-input {
  width: 100%;
  padding: 0.75rem 1rem;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-size: 1rem;
}

.filter-controls {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.sort-select {
  padding: 0.75rem 1rem;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-size: 0.9rem;
}

.view-toggle {
  display: flex;
  gap: 0;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  overflow: hidden;
}

.view-btn {
  padding: 0.75rem 1rem;
  border: none;
  background: white;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.3s;
}

.view-btn.active {
  background: #38618c;
  color: white;
}

.refresh-btn {
  padding: 0.75rem 1rem;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  background: white;
  cursor: pointer;
  font-size: 1.2rem;
}

.loading-container {
  text-align: center;
  padding: 3rem;
  color: #666;
}

.crypto-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 1.5rem;
}

.crypto-card {
  background: white;
  border-radius: 12px;
  padding: 1.5rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  transition: transform 0.3s, box-shadow 0.3s;
}

.crypto-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 1rem;
}

.crypto-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.crypto-logo {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  object-fit: cover;
}

.crypto-name {
  margin: 0;
  font-size: 1.1rem;
  font-weight: 600;
  color: #1a1a2e;
}

.crypto-symbol {
  margin: 0;
  font-size: 0.85rem;
  color: #666;
}

.change-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
}

.change-badge.positive {
  background: rgba(1, 255, 25, 0.1);
  color: #01ff19;
}

.change-badge.negative {
  background: rgba(255, 89, 100, 0.1);
  color: #ff5964;
}

.card-body {
  margin-bottom: 1.5rem;
}

.price-section {
  margin-bottom: 1rem;
}

.price-label {
  display: block;
  font-size: 0.85rem;
  color: #666;
  margin-bottom: 0.25rem;
}

.price-value {
  display: block;
  font-size: 1.5rem;
  font-weight: bold;
  color: #38618c;
}

.market-info {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.info-item {
  display: flex;
  justify-content: space-between;
}

.info-label {
  font-size: 0.85rem;
  color: #666;
}

.info-value {
  font-size: 0.9rem;
  font-weight: 600;
  color: #1a1a2e;
}

.card-actions {
  display: flex;
  gap: 0.5rem;
}

.btn-buy {
  flex: 1;
  padding: 0.75rem;
  background: linear-gradient(135deg, #01ff19 0%, #00cc14 100%);
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.3s;
}

.btn-buy:hover {
  transform: scale(1.05);
}

.btn-details {
  padding: 0.75rem 1rem;
  background: #f3f4f6;
  color: #38618c;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.3s;
}

.btn-details:hover {
  background: #e5e7eb;
}

/* List View Styles */
.crypto-list {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.crypto-table {
  width: 100%;
  border-collapse: collapse;
}

.crypto-table thead {
  background: #f5f5f5;
}

.crypto-table th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: #666;
  font-size: 0.85rem;
  text-transform: uppercase;
}

.crypto-table td {
  padding: 1rem;
  border-bottom: 1px solid #e0e0e0;
}

.crypto-table tbody tr:hover {
  background: #f9f9f9;
}

.crypto-cell {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.crypto-logo-small {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
}

.price-cell {
  font-weight: 600;
  color: #38618c;
}

.action-buttons {
  display: flex;
  gap: 0.5rem;
}

.btn-buy-small,
.btn-details-small {
  padding: 0.5rem 0.75rem;
  border: none;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-buy-small {
  background: #01ff19;
  color: white;
}

.btn-details-small {
  background: #f3f4f6;
  color: #38618c;
}

/* Modal Styles */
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
  border-radius: 12px;
  max-width: 500px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #e0e0e0;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.25rem;
}

.modal-close {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  color: #666;
}

.modal-body {
  padding: 1.5rem;
}

.form-group {
  margin-bottom: 1rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: #1a1a2e;
}

.form-input {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-size: 1rem;
}

.calculation-info {
  margin-top: 1rem;
  padding: 1rem;
  background: #f3f4f6;
  border-radius: 8px;
}

.modal-footer {
  display: flex;
  gap: 0.5rem;
  justify-content: flex-end;
  padding: 1.5rem;
  border-top: 1px solid #e0e0e0;
}

.btn-primary,
.btn-secondary {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary {
  background: #01ff19;
  color: white;
}

.btn-secondary {
  background: #e0e0e0;
  color: #1a1a2e;
}

@media (max-width: 768px) {
  .crypto-market-container {
    padding: 1rem;
  }

  .market-header {
    flex-direction: column;
    gap: 1rem;
  }

  .crypto-grid {
    grid-template-columns: 1fr;
  }

  .filters-section {
    flex-direction: column;
  }

  .search-wrapper {
    width: 100%;
  }
}
</style>
