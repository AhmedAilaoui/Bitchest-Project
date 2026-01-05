<template>
  <div class="wallet-main">
    <!-- Hero Section -->
    <div class="hero-section">
      <div class="hero-content">
        <h1>Portefeuille</h1>
        <p>Gestion de vos investissements</p>
      </div>
      <div class="hero-balance">
        <span class="balance-label">Solde Total</span>
        <span class="balance-value"
          >{{ Number(eurBalance || 0).toFixed(2) }} €</span
        >
      </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="stats-row">
      <div class="stat-item">
        <div class="stat-number">{{ displayedCryptoList.length }}</div>
        <div class="stat-label">Actifs Crypto</div>
      </div>
      <div class="stat-item">
        <div
          class="stat-number"
          :class="Number(gainLoss || 0) >= 0 ? 'positive' : 'negative'"
        >
          {{ Number(gainLoss || 0) >= 0 ? "+" : ""
          }}{{ Number(gainLoss || 0).toFixed(2) }}€
        </div>
        <div class="stat-label">Gain/Perte 24h</div>
      </div>
      <div class="stat-item">
        <button class="btn-refresh" @click="loadWalletData" :disabled="loading">
          {{ loading ? "⏳ Chargement..." : "🔄 Rafraîchir" }}
        </button>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-bar">
      <button class="btn-buy" @click="openBuyModal">💳 Acheter</button>
      <button class="btn-sell" @click="openSellModal">📤 Vendre</button>
    </div>

    <!-- Portfolio Cards -->
    <div class="portfolio-section">
      <h2 class="section-title">Mes Avoirs</h2>

      <!-- EUR Balance Card -->
      <div class="portfolio-grid">
        <div class="portfolio-card eur-card">
          <div class="card-header">
            <div class="card-title-section">
              <h3>Euro</h3>
              <span class="symbol">EUR</span>
            </div>
            <span class="change-badge">0.00%</span>
          </div>

          <div class="card-body">
            <div class="info-group">
              <span class="label">Solde</span>
              <span class="value">{{ Number(balance || 0).toFixed(2) }} €</span>
            </div>
            <div class="info-group">
              <span class="label">Devise</span>
              <span class="value">Fiduciaire</span>
            </div>
            <div class="info-group total">
              <span class="label">Valeur Totale</span>
              <span class="value"
                >{{ Number(totalBalance  || 0).toFixed(2) }} €</span
              >
            </div>
          </div>

          <div class="card-footer">
            <button class="btn-action disabled" disabled title="Non applicable">
              -
            </button>
          </div>
        </div>
      </div>

      <!-- Cryptocurrencies Section -->
      <h3 class="subsection-title">Cryptomonnaies</h3>

      <div v-if="loading" class="empty-portfolio">
        <div class="empty-icon">⏳</div>
        <p>Chargement du portefeuille...</p>
      </div>
      <div v-else-if="displayedCryptoList.length === 0" class="empty-portfolio">
        <div class="empty-icon">📦</div>
        <p>Aucune cryptomonnaie dans votre portefeuille</p>
        <button class="btn-get-started" @click="openBuyModal">Commencer</button>
      </div>

      <div v-else class="portfolio-grid">
        <div
          v-for="crypto in displayedCryptoList"
          :key="crypto.id"
          class="portfolio-card"
        >
          <div class="card-header">
            <img :src="crypto.logo" :alt="crypto.name" class="crypto-logo" />
            <div class="card-title-section">
              <h3>{{ crypto.name }}</h3>
              <span class="symbol">{{ crypto.symbol }}</span>
            </div>
            <span
              class="change-badge"
              :class="(crypto?.change_24h || 0) >= 0 ? 'up' : 'down'"
            >
              {{ (crypto?.change_24h || 0) >= 0 ? "↑" : "↓" }}
              {{ Math.abs(crypto?.change_24h || 0).toFixed(2) }}%
            </span>
          </div>

          <div class="card-body">
            <div class="info-group">
              <span class="label">Quantité</span>
              <span class="value">{{
                (crypto?.quantity || 0).toFixed(4)
              }}</span>
            </div>
            <div class="info-group">
              <span class="label">Prix Unitaire</span>
              <span class="value"
                >{{ (crypto?.current_price || 0).toFixed(2) }} €</span
              >
            </div>
            <div class="info-group total">
              <span class="label">Valeur Totale</span>
              <span class="value"
                >{{
                  (
                    (crypto?.quantity || 0) * (crypto?.current_price || 0)
                  ).toFixed(2)
                }}
                €</span
              >
            </div>
          </div>

          <div class="card-footer">
            <button
              class="btn-action buy"
              @click="openBuyMore(crypto)"
              title="Acheter"
            >
              +
            </button>
            <button
              class="btn-action sell"
              @click="openSellItem(crypto)"
              title="Vendre"
            >
              -
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Distribution Chart -->
    <div v-if="cryptoList.length > 0" class="distribution-section">
      <h2 class="section-title">Distribution</h2>
      <div class="distribution-bars">
        <div v-for="crypto in cryptoList" :key="crypto.id" class="bar-item">
          <div class="bar-info">
            <span class="bar-name">{{ crypto.symbol }}</span>
            <span class="bar-percent">{{ getPercentage(crypto) }}%</span>
          </div>
          <div class="bar-container">
            <div
              class="bar-fill"
              :style="{ width: getPercentage(crypto) + '%' }"
            ></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Holdings Table -->
    <div v-if="cryptoList.length > 0" class="holdings-section">
      <h2 class="section-title">Détails</h2>
      <div class="table-container">
        <table class="holdings-table">
          <thead>
            <tr>
              <th>Crypto</th>
              <th>Quantité</th>
              <th>Prix</th>
              <th>Valeur</th>
              <th>24h</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="crypto in cryptoList" :key="crypto.id">
              <td>
                <strong>{{ crypto.symbol }}</strong>
              </td>
              <td>{{ (crypto?.quantity || 0).toFixed(4) }}</td>
              <td>{{ (crypto?.current_price || 0).toFixed(2) }} €</td>
              <td>
                {{
                  (
                    (crypto?.quantity || 0) * (crypto?.current_price || 0)
                  ).toFixed(2)
                }}
                €
              </td>
              <td :class="(crypto?.change_24h || 0) >= 0 ? 'up' : 'down'">
                {{ (crypto?.change_24h || 0) >= 0 ? "+" : ""
                }}{{ (crypto?.change_24h || 0).toFixed(2) }}%
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Buy Modal -->
    <div v-if="buyModal" class="modal-backdrop" @click="buyModal = false">
      <div class="modal-dialog" @click.stop>
        <div class="modal-header">
          <h3>💳 Acheter une Cryptomonnaie</h3>
          <button class="close-btn" @click="buyModal = false">✕</button>
        </div>

        <div class="modal-content">
          <div class="form-group">
            <label>Sélectionner une crypto</label>
            <select v-model="buyForm.crypto_id" class="form-input">
              <option value="">-- Choisir --</option>
              <option
                v-for="crypto in availableCryptos"
                :key="crypto?.id"
                :value="crypto?.id"
              >
                {{ crypto?.name || "Unknown" }} ({{ crypto?.symbol || "?" }})
              </option>
            </select>
          </div>

          <div class="form-group">
            <label>Quantité</label>
            <input
              v-model.number="buyForm.quantity"
              type="number"
              class="form-input"
              placeholder="0.0000"
              step="0.0001"
              min="0"
            />
          </div>

          <div class="amount-preview">
            <span>Montant estimé</span>
            <span class="amount"
              >{{ (calculateBuyAmount() || 0).toFixed(2) }} €</span
            >
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn-cancel" @click="buyModal = false">Annuler</button>
          <button class="btn-confirm" @click="confirmBuy">Confirmer</button>
        </div>
      </div>
    </div>

    <!-- Sell Modal -->
    <div v-if="sellModal" class="modal-backdrop" @click="sellModal = false">
      <div class="modal-dialog" @click.stop>
        <div class="modal-header">
          <h3>📤 Vendre une Cryptomonnaie</h3>
          <button class="close-btn" @click="sellModal = false">✕</button>
        </div>

        <div class="modal-content">
          <div class="form-group">
            <label>Sélectionner une crypto</label>
            <select v-model="sellForm.crypto_id" class="form-input">
              <option value="">-- Choisir --</option>
              <option
                v-for="crypto in displayedCryptoList"
                :key="crypto.id"
                :value="crypto.id"
              >
                {{ crypto?.name || "Unknown" }} -
                {{ (crypto?.quantity || 0).toFixed(4) }} dispo
              </option>
            </select>
          </div>

          <div class="form-group">
            <label>Quantité à vendre</label>
            <input
              v-model.number="sellForm.quantity"
              type="number"
              class="form-input"
              placeholder="0.0000"
              step="0.0001"
              min="0"
            />
          </div>

          <div class="amount-preview">
            <span>Montant estimé</span>
            <span class="amount"
              >{{ (calculateSellAmount() || 0).toFixed(2) }} €</span
            >
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn-cancel" @click="sellModal = false">Annuler</button>
          <button class="btn-confirm" @click="confirmSell">Vendre</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import cryptoDataService from "@/services/cryptoDataService";
import dataService from "@/services/dataService";
// eslint-disable-next-line no-unused-vars
import { normalizeImageUrl } from "@/utils/imageUtils";

export default {
  name: "UserWallet",
  data() {
    return {
      cryptoList: [],
      wallet: {},
      walletData: {},
      cashBalance: 0,
      totalValue: 0,
      availableCryptos: [],
      buyModal: false,
      sellModal: false,
      loading: false,
      buyForm: {
        crypto_id: "",
        quantity: 0,
      },
      sellForm: {
        crypto_id: "",
        quantity: 0,
      },
    };
  },
  async mounted() {
    await this.loadWalletData();
  },
  computed: {
    // Filter out EUR (id: 0) from the display list - only show actual cryptos
    displayedCryptoList() {
      return this.cryptoList.filter((crypto) => crypto.id !== 0);
    },
    balance() {
      // Utiliser directement cashBalance qui est mis à jour après chaque transaction
      return Number(this.cashBalance) || 0;
    },
    // Get EUR balance separately
    eurBalance() {
      // Utiliser directement cashBalance qui est mis à jour après chaque transaction
      return Number(this.cashBalance) || 0;
    },
    // Calcul réactif du solde total (valeur des cryptos + solde EUR)
    // IMPORTANT: Cette formule doit être identique à celle de UserDashboard.vue
    totalBalance() {
      // Calculer la valeur totale des cryptos
      const cryptoValue = this.cryptoList.reduce((sum, crypto) => {
        const quantity = Number(crypto?.quantity) || 0;
        const price = Number(crypto?.current_price) || 0;
        return Number(sum) + quantity * price;
      }, 0);
      // Ajouter le solde EUR (utiliser cashBalance directement)
      const eurBalance = Number(this.cashBalance) || 0;
      const total = Number(cryptoValue) + Number(eurBalance);

      // Log pour debug - vérifier que la computed property est appelée
      console.log("💰 Wallet totalBalance computed:", {
        cryptoValue,
        eurBalance,
        cashBalance: this.cashBalance,
        total,
        cryptoListLength: this.cryptoList.length,
      });

      return total;
    },
    gainLoss() {
      // Calcul approximatif basé sur le change24h
      const value = this.cryptoList.reduce((sum, crypto) => {
        const quantity = Number(crypto?.quantity) || 0;
        const price = Number(crypto?.current_price) || 0;
        const change = Number(crypto?.change_24h) || 0;
        const cryptoValue = quantity * price;
        return Number(sum) + (cryptoValue * change) / 100;
      }, 0);
      return Number(value) || 0;
    },
  },
  watch: {
    // Surveiller les changements pour debug
    cashBalance(newVal, oldVal) {
      console.log("👀 Wallet cashBalance changed:", { oldVal, newVal });
    },
    cryptoList: {
      handler(newVal, oldVal) {
        console.log("👀 Wallet cryptoList changed:", {
          oldLength: oldVal?.length || 0,
          newLength: newVal?.length || 0,
        });
      },
      deep: true,
    },
  },
  methods: {
    async loadWalletData() {
      this.loading = true;
      try {
        const [walletData, allCryptos] = await Promise.all([
          dataService.getUserWallet(),
          cryptoDataService.getAllCryptocurrencies(),
        ]);

        // Stocker les données complètes
        this.walletData = walletData || {};
        this.wallet = walletData?.wallet || walletData || {};

        // Extraire le solde correctement - sera utilisé dans la computed property totalBalance
        // Le backend retourne cash_balance (snake_case), le service frontend adapte en cashBalance (camelCase)
        const rawBalance =
          walletData?.cashBalance ||
          walletData?.cash_balance ||
          walletData?.wallet?.balance ||
          0;
        const newCashBalance = Number(rawBalance) || 0;

        // Mettre à jour cashBalance - Vue 3 détecte automatiquement les changements
        this.cashBalance = newCashBalance;
        this.totalValue = Number(walletData?.total_value || 0) || 0;

        console.log("🔍 Wallet - Données chargées:", {
          walletData,
          cashBalance: this.cashBalance,
          newCashBalance,
          rawBalance,
          totalValue: this.totalValue,
          cryptoListLength: this.cryptoList.length,
        });

        this.availableCryptos = allCryptos || [];

        // Mapper les holdings du wallet avec les prix actuels des cryptos
        // IMPORTANT: Utiliser h.price en priorité (prix actuel depuis le backend)
        // puis crypto?.currentPrice comme fallback pour garantir la cohérence avec UserDashboard
        const holdings = walletData?.holdings || [];
        const newCryptoList = holdings.map((h) => {
          const crypto = this.availableCryptos.find(
            (c) => c.id === h.crypto_id
          );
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
            current_price: currentPrice,
            change_24h: parseFloat(crypto?.change24h) || 0,
          };
        });

        // Mettre à jour cryptoList - Utiliser splice pour Vue 3
        this.cryptoList.splice(0, this.cryptoList.length, ...newCryptoList);

        console.log("🔍 Wallet - Données chargées:", {
          walletData,
          cashBalance: this.cashBalance,
          newCashBalance,
          rawBalance,
          totalValue: this.totalValue,
          cryptoListLength: this.cryptoList.length,
          holdingsLength: holdings.length,
        });
      } catch (error) {
        console.error("Erreur lors du chargement du portefeuille:", error);
        this.cryptoList = [];
        this.availableCryptos = [];
        this.cashBalance = 0;
        this.totalValue = 0;
      } finally {
        this.loading = false;
      }
    },
    getPercentage(crypto) {
      const total = this.totalBalance;
      if (total === 0 || !total) return 0;
      const value = (crypto?.quantity || 0) * (crypto?.current_price || 0);
      return ((value / total) * 100).toFixed(1);
    },
    calculateBuyAmount() {
      if (!this.buyForm.crypto_id || !this.availableCryptos) return 0;
      const crypto = this.availableCryptos.find(
        (c) => c.id === this.buyForm.crypto_id
      );
      if (!crypto || !crypto.currentPrice) return 0;
      return this.buyForm.quantity * crypto.currentPrice;
    },
    calculateSellAmount() {
      if (!this.sellForm.crypto_id || !this.cryptoList) return 0;
      const crypto = this.cryptoList.find(
        (c) => c.id === this.sellForm.crypto_id
      );
      if (!crypto || !crypto.current_price) return 0;
      return this.sellForm.quantity * crypto.current_price;
    },
    openBuyModal() {
      this.buyForm = { crypto_id: "", quantity: 0 };
      this.buyModal = true;
    },
    openBuyMore(crypto) {
      this.buyForm = { crypto_id: crypto.id, quantity: 0 };
      this.buyModal = true;
    },
    openSellModal() {
      this.sellForm = { crypto_id: "", quantity: 0 };
      this.sellModal = true;
    },
    openSellItem(crypto) {
      this.sellForm = { crypto_id: crypto.id, quantity: 0 };
      this.sellModal = true;
    },
    async confirmBuy() {
      if (!this.buyForm.crypto_id || this.buyForm.quantity <= 0) {
        alert("Veuillez remplir tous les champs");
        return;
      }

      try {
        await dataService.buyCrypto(
          parseInt(this.buyForm.crypto_id),
          parseFloat(this.buyForm.quantity)
        );

        alert("✅ Achat effectué avec succès !");
        this.buyModal = false;
        this.buyForm = { crypto_id: "", quantity: 0 };
        // Recharger les données du wallet
        await this.loadWalletData();

        // Attendre que Vue mette à jour les computed properties
        await this.$nextTick();

        // Vérifier que le solde a été mis à jour
        console.log("🔍 Après achat - Solde:", {
          cashBalance: this.cashBalance,
          eurBalance: this.eurBalance,
          totalBalance: this.totalBalance,
          cryptoListLength: this.cryptoList.length,
        });
      } catch (error) {
        const message =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors de l'achat";
        alert(`❌ ${message}`);
        console.error("Erreur lors de l'achat:", error);
      }
    },
    async confirmSell() {
      if (!this.sellForm.crypto_id || this.sellForm.quantity <= 0) {
        alert("Veuillez remplir tous les champs");
        return;
      }

      const crypto = this.cryptoList.find(
        (c) => c.id === this.sellForm.crypto_id
      );
      if (!crypto) {
        alert("Cryptomonnaie non trouvée");
        return;
      }

      if (crypto.quantity < this.sellForm.quantity) {
        alert(
          "Quantité insuffisante. Vous avez " +
            (crypto?.quantity || 0).toFixed(4) +
            " disponibles."
        );
        return;
      }

      try {
        await dataService.sellCrypto(
          parseInt(this.sellForm.crypto_id),
          parseFloat(this.sellForm.quantity)
        );

        alert("✅ Vente effectuée avec succès !");
        this.sellModal = false;
        this.sellForm = { crypto_id: "", quantity: 0 };
        // Recharger les données du wallet
        await this.loadWalletData();

        // Attendre que Vue mette à jour les computed properties
        await this.$nextTick();

        // Vérifier que le solde a été mis à jour
        console.log("🔍 Après vente - Solde:", {
          cashBalance: this.cashBalance,
          eurBalance: this.eurBalance,
          totalBalance: this.totalBalance,
          cryptoListLength: this.cryptoList.length,
        });
      } catch (error) {
        const message =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors de la vente";
        alert(`❌ ${message}`);
        console.error("Erreur lors de la vente:", error);
      }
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

.wallet-main {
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

.hero-content h1 {
  font-size: 42px;
  font-weight: 800;
  margin-bottom: 8px;
}

.hero-content p {
  font-size: 16px;
  opacity: 0.9;
}

.hero-balance {
  text-align: right;
}

.balance-label {
  display: block;
  font-size: 13px;
  opacity: 0.8;
  margin-bottom: 8px;
}

.balance-value {
  display: block;
  font-size: 36px;
  font-weight: 700;
}

/* Stats Row */
.stats-row {
  display: flex;
  gap: 20px;
  margin-bottom: 30px;
  flex-wrap: wrap;
}

.stat-item {
  flex: 1;
  min-width: 150px;
  background: white;
  padding: 20px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
}

.stat-item:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.stat-number {
  font-size: 28px;
  font-weight: 700;
  color: #667eea;
  margin-bottom: 8px;
}

.stat-number.positive {
  color: #4ade80;
}

.stat-number.negative {
  color: #ef4444;
}

.stat-label {
  font-size: 12px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.btn-refresh {
  background: white;
  border: 2px solid #667eea;
  color: #667eea;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  width: 100%;
}

.btn-refresh:hover {
  background: #667eea;
  color: white;
}

/* Action Bar */
.action-bar {
  display: flex;
  gap: 15px;
  margin-bottom: 40px;
}

.btn-buy,
.btn-sell {
  flex: 1;
  padding: 16px;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-buy {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.btn-buy:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
}

.btn-sell {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

.btn-sell:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(245, 87, 108, 0.3);
}

/* Portfolio Section */
.portfolio-section {
  margin-bottom: 40px;
}

.section-title {
  font-size: 24px;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 25px;
  position: relative;
  padding-left: 15px;
}

.section-title::before {
  content: "";
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 24px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 2px;
}

.empty-portfolio {
  background: white;
  border-radius: 16px;
  padding: 60px 20px;
  text-align: center;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.empty-icon {
  font-size: 48px;
  margin-bottom: 15px;
}

.empty-portfolio p {
  font-size: 16px;
  color: #6b7280;
  margin-bottom: 25px;
}

.btn-get-started {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border: none;
  padding: 12px 30px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-get-started:hover {
  transform: scale(1.05);
}

/* Portfolio Grid */
.portfolio-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 20px;
}

.portfolio-card {
  background: white;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  border: 2px solid transparent;
}

.portfolio-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
  border-color: #667eea;
}

.card-header {
  background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 15px;
}

.crypto-logo {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  object-fit: contain;
  background: white;
  padding: 4px;
}

.card-title-section {
  flex: 1;
}

.card-title-section h3 {
  font-size: 16px;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 4px;
}

.symbol {
  font-size: 12px;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.change-badge {
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
}

.change-badge.up {
  background: #dcfce7;
  color: #15803d;
}

.change-badge.down {
  background: #fee2e2;
  color: #b91c1c;
}

.card-body {
  padding: 20px;
  border-top: 1px solid #e5e7eb;
}

.info-group {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  font-size: 14px;
}

.info-group.total {
  margin-top: 15px;
  padding-top: 15px;
  border-top: 1px solid #e5e7eb;
  font-weight: 600;
  font-size: 15px;
}

.info-group .label {
  color: #6b7280;
}

.info-group .value {
  color: #1f2937;
  font-weight: 600;
}

.info-group.total .value {
  color: #667eea;
  font-size: 16px;
}

.card-footer {
  padding: 15px 20px;
  display: flex;
  gap: 10px;
  background: #f9fafb;
}

.btn-action {
  flex: 1;
  padding: 10px;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-action.buy {
  background: #dcfce7;
  color: #15803d;
}

.btn-action.buy:hover {
  background: #bbf7d0;
}

.btn-action.sell {
  background: #fee2e2;
  color: #b91c1c;
}

.btn-action.sell:hover {
  background: #fca5a5;
}

/* Distribution Section */
.distribution-section {
  background: white;
  border-radius: 16px;
  padding: 30px;
  margin-bottom: 40px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.distribution-bars {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.bar-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.bar-info {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 600;
}

.bar-name {
  color: #1f2937;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.bar-percent {
  color: #667eea;
}

.bar-container {
  height: 8px;
  background: #e5e7eb;
  border-radius: 4px;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
  border-radius: 4px;
  transition: width 0.3s ease;
}

/* Holdings Table */
.holdings-section {
  background: white;
  border-radius: 16px;
  padding: 30px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.table-container {
  overflow-x: auto;
}

.holdings-table {
  width: 100%;
  border-collapse: collapse;
}

.holdings-table thead th {
  padding: 15px;
  text-align: left;
  font-size: 12px;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
}

.holdings-table tbody tr {
  border-bottom: 1px solid #e5e7eb;
  transition: all 0.3s ease;
}

.holdings-table tbody tr:hover {
  background: #f9fafb;
}

.holdings-table tbody td {
  padding: 15px;
  font-size: 14px;
  color: #1f2937;
}

.holdings-table td.up {
  color: #15803d;
  font-weight: 600;
}

.holdings-table td.down {
  color: #b91c1c;
  font-weight: 600;
}

/* Modal */
.modal-backdrop {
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

.modal-dialog {
  background: white;
  border-radius: 20px;
  max-width: 450px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
  padding: 25px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-header h3 {
  font-size: 18px;
  font-weight: 700;
  color: #1f2937;
}

.close-btn {
  background: none;
  border: none;
  font-size: 24px;
  color: #6b7280;
  cursor: pointer;
  transition: color 0.3s ease;
}

.close-btn:hover {
  color: #1f2937;
}

.modal-content {
  padding: 25px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 8px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.form-input {
  width: 100%;
  padding: 12px 15px;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.3s ease;
  font-family: inherit;
}

.form-input:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.amount-preview {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 15px;
  border-radius: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  font-weight: 600;
}

.amount {
  font-size: 16px;
}

.modal-footer {
  padding: 20px 25px;
  display: flex;
  gap: 15px;
  background: #f9fafb;
  border-top: 1px solid #e5e7eb;
  border-radius: 0 0 20px 20px;
}

.btn-cancel,
.btn-confirm {
  flex: 1;
  padding: 12px;
  border: none;
  border-radius: 8px;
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

.btn-confirm {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.btn-confirm:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
}

.eur-card {
  border: 2px solid #f3e8ff;
  background: linear-gradient(135deg, #f8fafc 0%, #ede9fe 100%);
}

.eur-card .card-header {
  background: linear-gradient(135deg, #a78bfa 0%, #e9d5ff 100%);
}

.eur-card .change-badge {
  background: #e9d5ff;
  color: #7c3aed;
  border: none;
}

.btn-action.disabled {
  background: #e5e7eb;
  color: #9ca3af;
  cursor: not-allowed;
  opacity: 0.6;
}

.btn-action.disabled:hover {
  background: #e5e7eb;
  transform: none;
}

.subsection-title {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
  margin-top: 30px;
  margin-bottom: 15px;
  padding-left: 10px;
  border-left: 4px solid #667eea;
}

/* Responsive */
@media (max-width: 768px) {
  .wallet-main {
    padding: 20px 15px;
  }

  .hero-section {
    flex-direction: column;
    text-align: center;
    padding: 30px 20px;
  }

  .hero-content h1 {
    font-size: 32px;
  }

  .hero-balance {
    text-align: center;
    margin-top: 20px;
  }

  .stats-row {
    flex-direction: column;
  }

  .portfolio-grid {
    grid-template-columns: 1fr;
  }

  .modal-dialog {
    max-width: 95%;
  }
}
</style>
