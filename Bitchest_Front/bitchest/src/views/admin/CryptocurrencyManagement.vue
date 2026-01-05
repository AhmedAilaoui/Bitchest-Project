<template>
  <div class="crypto-management">
    <!-- Notification -->
    <div v-if="notification" :class="['notification', notification.type]">
      {{ notification.message }}
    </div>
    <div class="section-header">
      <div>
        <h2>Gestion des Crypto-monnaies</h2>
        <p>Consulter et gérer les crypto-monnaies</p>
      </div>
      <button class="btn-primary" @click="openCreateCryptoModal">
        + Ajouter Crypto
      </button>
    </div>

    <div class="filters-bar">
      <input
        v-model="searchQuery"
        type="text"
        class="search-input"
        placeholder="Rechercher par nom ou symbole..."
      />
    </div>

    <div class="card">
      <div class="table-container">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nom</th>
              <th>Symbole</th>
              <th>Prix Actuel</th>
              <th>Variation 24h</th>
              <th>Market Cap</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="crypto in filteredCryptos" :key="crypto.id">
              <td>#{{ crypto.id }}</td>
              <td>
                <div class="crypto-cell">
                  <img
                    :src="crypto.logo"
                    :alt="crypto.name"
                    class="crypto-logo"
                  />
                  <span>{{ crypto.name }}</span>
                </div>
              </td>
              <td>{{ crypto.symbol }}</td>
              <td class="price">${{ crypto.currentPrice }}</td>
              <td>
                <span
                  class="change"
                  :class="crypto.change24h > 0 ? 'positive' : 'negative'"
                >
                  {{ crypto.change24h > 0 ? "+" : "" }}{{ crypto.change24h }}%
                </span>
              </td>
              <td>${{ formatMarketCap(crypto.marketCap) }}</td>
              <td>
                <span
                  class="badge"
                  :class="
                    crypto.status === 'Active' ? 'badge-success' : 'badge-error'
                  "
                  >{{ crypto.status }}</span
                >
              </td>
              <td>
                <div class="action-buttons">
                  <button
                    class="btn-icon details"
                    @click="viewDetails(crypto.id)"
                    title="Détails"
                  >
                    📊
                  </button>
                  <button
                    class="btn-icon"
                    @click="editCrypto(crypto)"
                    title="Modifier"
                  >
                    ✏️
                  </button>
                  <button
                    class="btn-icon danger"
                    @click="deleteCrypto(crypto)"
                    title="Supprimer"
                  >
                    🗑️
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Création/Modification Crypto -->
    <div v-if="showCryptoModal" class="modal-overlay" @click="closeCryptoModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>{{ editingCrypto ? "Modifier Crypto" : "Ajouter Crypto" }}</h3>
          <button class="modal-close" @click="closeCryptoModal">&times;</button>
        </div>

        <div class="modal-body">
          <div class="form-group">
            <label>Nom</label>
            <input v-model="cryptoForm.name" type="text" class="form-input" />
          </div>

          <div class="form-group">
            <label>Symbole</label>
            <input v-model="cryptoForm.symbol" type="text" class="form-input" />
          </div>

          <div class="form-group">
            <label>Prix Actuel</label>
            <input
              v-model="cryptoForm.currentPrice"
              type="number"
              class="form-input"
              step="0.01"
            />
          </div>

          <div class="form-group">
            <label>Market Cap</label>
            <input
              v-model="cryptoForm.marketCap"
              type="number"
              class="form-input"
            />
          </div>

          <div class="form-group">
            <label>Variation 24h (%)</label>
            <input
              v-model="cryptoForm.change24h"
              type="number"
              class="form-input"
              step="0.01"
            />
          </div>

          <div class="form-group">
            <label>Statut</label>
            <select v-model="cryptoForm.in_stock" class="form-input">
              <option :value="true">En stock</option>
              <option :value="false">Hors stock</option>
            </select>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn-secondary" @click="closeCryptoModal">
            Annuler
          </button>
          <button class="btn-primary" @click="saveCrypto">
            {{ editingCrypto ? "Mettre à jour" : "Ajouter" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import cryptoDataService from "@/services/cryptoDataService";
import dataService from "@/services/dataService";

export default {
  name: "CryptocurrencyManagement",
  data() {
    return {
      cryptos: [],
      searchQuery: "",
      showCryptoModal: false,
      editingCrypto: null,
      notification: null,
      loading: false,
      cryptoForm: {
        name: "",
        symbol: "",
        logo: "",
        currentPrice: 0,
        change24h: 0,
        marketCap: 0,
        in_stock: true,
      },
    };
  },
  async mounted() {
    await this.loadCryptos();
  },
  computed: {
    filteredCryptos() {
      if (!this.cryptos || this.cryptos.length === 0) return [];
      return this.cryptos.filter((crypto) => {
        return (
          crypto.name.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
          crypto.symbol.toLowerCase().includes(this.searchQuery.toLowerCase())
        );
      });
    },
  },
  methods: {
    async loadCryptos() {
      this.loading = true;
      try {
        this.cryptos = await cryptoDataService.getAllCryptocurrencies();
      } catch (error) {
        this.showNotification(
          "Erreur lors du chargement des cryptomonnaies",
          "error"
        );
        console.error(error);
      } finally {
        this.loading = false;
      }
    },
    formatMarketCap(value) {
      if (value >= 1e12) return (value / 1e12).toFixed(2) + "T";
      if (value >= 1e9) return (value / 1e9).toFixed(2) + "B";
      if (value >= 1e6) return (value / 1e6).toFixed(2) + "M";
      return value.toLocaleString();
    },
    openCreateCryptoModal() {
      this.editingCrypto = null;
      this.cryptoForm = {
        name: "",
        symbol: "",
        logo: "",
        currentPrice: 0,
        change24h: 0,
        marketCap: 0,
        in_stock: true,
      };
      this.showCryptoModal = true;
    },
    editCrypto(crypto) {
      this.editingCrypto = crypto;
      this.cryptoForm = {
        name: crypto.name,
        symbol: crypto.symbol,
        logo: crypto.logo || "",
        currentPrice: crypto.currentPrice,
        change24h: crypto.change24h,
        marketCap: crypto.marketCap,
        in_stock: crypto.status === "Active",
      };
      this.showCryptoModal = true;
    },
    closeCryptoModal() {
      this.showCryptoModal = false;
      this.editingCrypto = null;
    },
    async saveCrypto() {
      try {
        if (this.editingCrypto) {
          await dataService.updateCryptocurrency(this.editingCrypto.id, {
            name: this.cryptoForm.name,
            symbol: this.cryptoForm.symbol,
            currentPrice: this.cryptoForm.currentPrice,
            change24h: this.cryptoForm.change24h,
            marketCap: this.cryptoForm.marketCap,
            in_stock: this.cryptoForm.in_stock,
            image: this.cryptoForm.logo || null,
          });
          this.showNotification("Cryptomonnaie mise à jour", "success");
        } else {
          await dataService.addCryptocurrency({
            name: this.cryptoForm.name,
            symbol: this.cryptoForm.symbol,
            currentPrice: this.cryptoForm.currentPrice,
            change24h: this.cryptoForm.change24h,
            marketCap: this.cryptoForm.marketCap,
            in_stock: this.cryptoForm.in_stock,
            image: this.cryptoForm.logo || null,
          });
          this.showNotification("Cryptomonnaie ajoutée", "success");
        }
        await this.loadCryptos();
        this.closeCryptoModal();
      } catch (error) {
        const message =
          error?.response?.data?.message || "Erreur lors de l'opération";
        this.showNotification(message, "error");
      }
    },
    async deleteCrypto(crypto) {
      if (confirm(`Êtes-vous sûr de vouloir supprimer ${crypto.name} ?`)) {
        try {
          await dataService.deleteCryptocurrency(crypto.id);
          this.showNotification("Cryptomonnaie supprimée", "success");
          await this.loadCryptos();
        } catch (error) {
          const message =
            error?.response?.data?.message || "Erreur lors de la suppression";
          this.showNotification(message, "error");
        }
      }
    },
    showNotification(message, type = "info") {
      this.notification = { message, type };
      setTimeout(() => (this.notification = null), 3000);
    },
    viewDetails(cryptoId) {
      this.$router.push(`/admin/cryptos/${cryptoId}`);
    },
  },
};
</script>

<style scoped>
.crypto-management {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.section-header h2 {
  margin: 0;
  font-size: 24px;
  color: #1a1a2e;
}

.section-header p {
  margin: 5px 0 0 0;
  color: #999;
  font-size: 14px;
}

.filters-bar {
  display: flex;
  gap: 15px;
}

.search-input {
  padding: 10px 15px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-size: 14px;
  flex: 1;
  max-width: 400px;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #01ff19;
  box-shadow: 0 0 0 3px rgba(1, 255, 25, 0.1);
}

.card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  overflow: hidden;
}

.table-container {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table thead {
  background: #f5f5f5;
}

.data-table th {
  padding: 16px;
  text-align: left;
  font-weight: 600;
  color: #666;
  font-size: 12px;
  text-transform: uppercase;
  border-bottom: 2px solid #e0e0e0;
}

.data-table td {
  padding: 16px;
  border-bottom: 1px solid #e0e0e0;
  font-size: 14px;
}

.data-table tbody tr:hover {
  background: #f9f9f9;
}

.crypto-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.crypto-logo {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
}

.crypto-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(1, 255, 25, 0.1);
  border-radius: 50%;
  font-weight: bold;
  color: #01ff19;
}

.price {
  font-weight: 600;
  color: #1a1a2e;
}

.change {
  font-weight: 600;
}

.change.positive {
  color: #01ff19;
}

.change.negative {
  color: #ff5964;
}

.badge {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
}

.badge.actif {
  background: rgba(1, 255, 25, 0.2);
  color: #01ff19;
}

.badge.inactif {
  background: rgba(200, 200, 200, 0.2);
  color: #999;
}

.badge.maintenance {
  background: rgba(255, 183, 77, 0.2);
  color: #ffb74d;
}

.action-buttons {
  display: flex;
  gap: 8px;
}

.btn-icon {
  background: none;
  border: none;
  font-size: 18px;
  cursor: pointer;
  padding: 4px 8px;
  transition: all 0.3s ease;
}

.btn-icon:hover {
  transform: scale(1.2);
}

.btn-icon.danger:hover {
  color: #ff5964;
}

.btn-icon.details:hover {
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
  z-index: 100;
}

.modal-content {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 500px;
  width: 90%;
  overflow: hidden;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid #e0e0e0;
}

.modal-header h3 {
  margin: 0;
  font-size: 18px;
  color: #1a1a2e;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #999;
  transition: color 0.3s ease;
}

.modal-close:hover {
  color: #1a1a2e;
}

.modal-body {
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  max-height: 60vh;
  overflow-y: auto;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group label {
  margin-bottom: 8px;
  font-weight: 600;
  color: #1a1a2e;
  font-size: 14px;
}

.form-input {
  padding: 10px 14px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-family: inherit;
  font-size: 14px;
  transition: all 0.3s ease;
}

.form-input:focus {
  outline: none;
  border-color: #01ff19;
  box-shadow: 0 0 0 3px rgba(1, 255, 25, 0.1);
}

.modal-footer {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  padding: 16px 24px;
  border-top: 1px solid #e0e0e0;
}

.btn-primary,
.btn-secondary {
  padding: 10px 20px;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  text-transform: uppercase;
  font-size: 12px;
}

.btn-primary {
  background: #01ff19;
  color: #000;
  box-shadow: 0 4px 12px rgba(1, 255, 25, 0.3);
}

.btn-primary:hover {
  box-shadow: 0 6px 20px rgba(1, 255, 25, 0.4);
  transform: translateY(-2px);
}

.btn-secondary {
  background: #e0e0e0;
  color: #1a1a2e;
}

.btn-secondary:hover {
  background: #d0d0d0;
}

/* Notification */
.notification {
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 14px;
  animation: slideIn 0.3s ease;
  margin-bottom: 12px;
}

.notification.success {
  background: rgba(1, 255, 25, 0.1);
  color: #01ff19;
  border-left: 4px solid #01ff19;
}

.notification.error {
  background: rgba(255, 89, 100, 0.1);
  color: #ff5964;
  border-left: 4px solid #ff5964;
}

/* Responsive Design */
@media (max-width: 1024px) {
  .section-header {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
  }

  .table-container {
    overflow-x: auto;
  }
}

@media (max-width: 768px) {
  .crypto-management {
    padding: 1rem;
  }

  .section-header h2 {
    font-size: 20px;
  }

  .data-table {
    font-size: 12px;
  }

  .data-table th,
  .data-table td {
    padding: 10px 8px;
  }

  .crypto-cell {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .action-buttons {
    flex-direction: column;
    gap: 0.5rem;
  }

  .btn-icon {
    width: 100%;
  }

  .modal-content {
    max-width: 95%;
    margin: 10px;
  }
}

@media (max-width: 480px) {
  .filters-bar {
    flex-direction: column;
  }

  .search-input {
    max-width: 100%;
  }

  .data-table {
    display: block;
  }

  .data-table thead {
    display: none;
  }

  .data-table tbody,
  .data-table tr,
  .data-table td {
    display: block;
    width: 100%;
  }

  .data-table tr {
    margin-bottom: 1rem;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1rem;
  }

  .data-table td {
    text-align: right;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f0f0f0;
  }

  .data-table td:before {
    content: attr(data-label);
    float: left;
    font-weight: 600;
    color: #666;
  }
}
</style>
