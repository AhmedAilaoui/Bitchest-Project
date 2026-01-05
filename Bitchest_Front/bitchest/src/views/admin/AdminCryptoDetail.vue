<template>
  <div class="crypto-detail-container">
    <!-- Header avec retour -->
    <div class="detail-header">
      <button class="btn-back" @click="$router.back()">← Retour</button>
      <div class="crypto-header-info" v-if="crypto">
        <img
          :src="crypto.logo || getDefaultLogo(crypto.symbol)"
          :alt="crypto.name"
          class="crypto-logo-large"
          @error="handleImageError"
        />
        <div>
          <h1>{{ crypto.name }}</h1>
          <p class="crypto-symbol">{{ crypto.symbol }}</p>
        </div>
      </div>
      <button class="btn-refresh" @click="loadData" :disabled="loading">
        🔄 Actualiser
      </button>
    </div>

    <!-- Statistiques principales -->
    <div class="stats-grid" v-if="crypto">
      <div class="stat-card">
        <span class="stat-label">Prix actuel</span>
        <span class="stat-value">{{
          formatCurrency(crypto.currentPrice)
        }}</span>
      </div>
      <div class="stat-card">
        <span class="stat-label">Market Cap</span>
        <span class="stat-value">{{ formatMarketCap(crypto.marketCap) }}</span>
      </div>
      <div class="stat-card">
        <span class="stat-label">Volume 24h</span>
        <span class="stat-value">{{
          formatMarketCap((crypto.marketCap || 0) * 0.03)
        }}</span>
      </div>
      <div class="stat-card">
        <span class="stat-label">Variation 24h</span>
        <span
          class="stat-value"
          :class="crypto.change24h >= 0 ? 'positive' : 'negative'"
        >
          {{ crypto.change24h >= 0 ? "+" : ""
          }}{{ crypto.change24h.toFixed(2) }}%
        </span>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid" v-if="stats">
      <div class="kpi-card">
        <span class="kpi-label">Variation 30j</span>
        <span
          class="kpi-value"
          :class="stats.price_change_pct >= 0 ? 'positive' : 'negative'"
        >
          {{ stats.price_change_pct >= 0 ? "+" : ""
          }}{{ stats.price_change_pct.toFixed(2) }}%
        </span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Prix Min</span>
        <span class="kpi-value">{{ stats.min.toFixed(8) }}</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Prix Max</span>
        <span class="kpi-value">{{ stats.max.toFixed(8) }}</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Moyenne</span>
        <span class="kpi-value">{{ stats.avg.toFixed(8) }}</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Volatilité</span>
        <span class="kpi-value">{{ stats.volatility.toFixed(8) }}</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Volume Total</span>
        <span class="kpi-value">{{ formatNumber(stats.volume_sum) }}</span>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-container">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        class="tab-button"
        :class="{ active: activeTab === tab.id }"
        @click="activeTab = tab.id"
      >
        {{ tab.label }}
      </button>
    </div>

    <!-- Tab Content -->
    <div class="tab-content">
      <!-- Graphique -->
      <div v-if="activeTab === 'chart'" class="chart-section">
        <div class="chart-header">
          <h3>Évolution du Prix ({{ selectedPeriod === 1 ? '24h' : selectedPeriod + ' jours' }})</h3>
          <div class="chart-controls">
            <button
              v-for="period in periods"
              :key="period"
              class="period-btn"
              :class="{ active: selectedPeriod === period }"
              @click="
                selectedPeriod = period;
                loadData();
              "
            >
              {{ period === 1 ? '24h' : period + 'j' }}
            </button>
          </div>
        </div>
        <div class="chart-container">
          <canvas ref="chartCanvas"></canvas>
        </div>
      </div>

      <!-- Tableau -->
      <div v-if="activeTab === 'table'" class="table-section">
        <div class="table-header">
          <h3>Historique des Prix</h3>
          <div class="table-controls">
            <select
              v-model="selectedPeriod"
              @change="loadData()"
              class="period-select"
            >
              <option :value="1">24 heures</option>
              <option :value="7">7 jours</option>
              <option :value="30">30 jours</option>
            </select>
          </div>
        </div>
        <div class="table-wrapper">
          <table class="history-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Open</th>
                <th>Close</th>
                <th>High</th>
                <th>Low</th>
                <th>Volume</th>
                <th>Market Cap</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td colspan="7" class="loading-cell">Chargement...</td>
              </tr>
              <tr v-else-if="history.length === 0">
                <td colspan="7" class="empty-cell">Aucune donnée disponible</td>
              </tr>
              <tr v-else v-for="item in history" :key="item.date">
                <td>{{ formatDate(item.date) }}</td>
                <td>{{ formatPrice(item.open) }}</td>
                <td class="close-price">{{ formatPrice(item.close) }}</td>
                <td class="high-price">{{ formatPrice(item.high) }}</td>
                <td class="low-price">{{ formatPrice(item.low) }}</td>
                <td>{{ formatNumber(item.volume) }}</td>
                <td>{{ formatNumber(item.market_cap) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Informations -->
      <div v-if="activeTab === 'info'" class="info-section">
        <h3>Informations</h3>
        <div class="info-grid" v-if="crypto">
          <div class="info-item">
            <span class="info-label">Nom complet</span>
            <span class="info-value">{{ crypto.name }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Symbole</span>
            <span class="info-value badge">{{ crypto.symbol }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Statut</span>
            <span
              class="info-value badge"
              :class="
                crypto.status === 'Active' ? 'badge-success' : 'badge-error'
              "
            >
              {{ crypto.status }}
            </span>
          </div>
          <div class="info-item">
            <span class="info-label">Prix actuel</span>
            <span class="info-value">{{
              formatCurrency(crypto.currentPrice)
            }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Market Cap</span>
            <span class="info-value">{{
              formatMarketCap(crypto.marketCap)
            }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Variation 24h</span>
            <span
              class="info-value"
              :class="crypto.change24h >= 0 ? 'positive' : 'negative'"
            >
              {{ crypto.change24h >= 0 ? "+" : ""
              }}{{ crypto.change24h.toFixed(2) }}%
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, watch, nextTick } from "vue";
import { useRoute } from "vue-router";
import cryptoDataService from "@/services/cryptoDataService";
import { normalizeImageUrl } from "@/utils/imageUtils";
import {
  Chart,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  LineController,
  Title,
  Tooltip,
  Legend,
  Filler,
} from "chart.js";

Chart.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  LineController,
  Title,
  Tooltip,
  Legend,
  Filler
);

export default {
  name: "AdminCryptoDetail",
  setup() {
    const route = useRoute();
    const cryptoId = ref(parseInt(route.params.id));
    const crypto = ref(null);
    const history = ref([]);
    const stats = ref(null);
    const loading = ref(false);
    const activeTab = ref("chart");
    const selectedPeriod = ref(7); // Par défaut 7 jours
    const chartCanvas = ref(null);
    let chartInstance = null;

    const tabs = [
      { id: "chart", label: "Graphique" },
      { id: "table", label: "Tableau" },
      { id: "info", label: "Informations" },
    ];

    const periods = [1, 7, 30]; // 24h, 7 jours, 30 jours

    const loadCrypto = async () => {
      try {
        loading.value = true;
        const cryptoData = await cryptoDataService.getCryptocurrency(
          cryptoId.value
        );
        // S'assurer que le logo est correctement normalisé avec nom et symbole
        if (cryptoData) {
          cryptoData.logo = normalizeImageUrl(
            cryptoData.logo,
            cryptoData.name,
            cryptoData.symbol
          );
        }
        crypto.value = cryptoData;
      } catch (error) {
        console.error("Error loading crypto:", error);
      } finally {
        loading.value = false;
      }
    };

    const loadData = async () => {
      try {
        loading.value = true;
        const days = selectedPeriod.value;

        const [historyData, statsData] = await Promise.all([
          cryptoDataService.getPriceHistory(cryptoId.value, days),
          cryptoDataService.getPriceStatsDetailed(cryptoId.value, `${days}d`),
        ]);

        history.value = historyData;
        stats.value = statsData;

        await nextTick();
        if (activeTab.value === "chart") {
          updateChart();
        }
      } catch (error) {
        console.error("Error loading history:", error);
      } finally {
        loading.value = false;
      }
    };

    const updateChart = () => {
      if (!chartCanvas.value || !history.value.length) return;

      const ctx = chartCanvas.value.getContext("2d");

      if (chartInstance) {
        chartInstance.destroy();
      }

      const labels = history.value.map((item) => {
        const date = new Date(item.date);
        // Format professionnel avec point comme dans l'image : "13 oct.", "1 nov."
        const day = date.getDate();
        const month = date.toLocaleDateString("fr-FR", { month: "short" });
        return `${day} ${month}`;
      });
      const prices = history.value.map((item) => item.price || item.close);

      // Ligne bleue professionnelle comme dans l'image de référence
      const lineColor = "#3b82f6"; // Bleu professionnel
      const pointColor = "#01ff19"; // Points verts vibrants comme dans l'image

      // Créer un gradient bleu clair translucide professionnel pour le remplissage
      const chartHeight = chartCanvas.value.height || 450;
      const gradient = ctx.createLinearGradient(0, 0, 0, chartHeight);
      gradient.addColorStop(0, "rgba(59, 130, 246, 0.15)"); // Bleu très subtil
      gradient.addColorStop(0.5, "rgba(59, 130, 246, 0.08)");
      gradient.addColorStop(1, "rgba(59, 130, 246, 0.0)");

      chartInstance = new Chart(ctx, {
        type: "line",
        data: {
          labels: labels,
          datasets: [
            {
              label: "Prix",
              data: prices,
              borderColor: lineColor,
              backgroundColor: gradient,
              borderWidth: 2,
              fill: true,
              tension: 0.4,
              // Points verts visibles comme dans l'image de référence
              pointRadius: 4,
              pointHoverRadius: 6,
              pointHoverBorderWidth: 2,
              pointHoverBorderColor: pointColor,
              pointHoverBackgroundColor: "#ffffff",
              pointBackgroundColor: pointColor,
              pointBorderColor: "#ffffff",
              pointBorderWidth: 2,
              cubicInterpolationMode: "monotone",
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: {
            duration: 1000,
            easing: "easeInOutQuart",
          },
          interaction: {
            mode: "index",
            intersect: false,
          },
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              backgroundColor: "rgba(0, 0, 0, 0.9)",
              padding: 14,
              titleFont: {
                size: 13,
                weight: "600",
                family: "'Inter', 'Segoe UI', sans-serif",
              },
              bodyFont: {
                size: 15,
                weight: "bold",
                family: "'Inter', 'Segoe UI', sans-serif",
              },
              borderColor: lineColor,
              borderWidth: 1,
              cornerRadius: 8,
              displayColors: false,
              xAlign: "center",
              yAlign: "bottom",
              callbacks: {
                label: function (context) {
                  const value = context.parsed.y;
                  return formatCurrency(value);
                },
                title: function (context) {
                  return context[0].label;
                },
              },
            },
          },
          scales: {
            x: {
              grid: {
                display: true,
                color: "rgba(0, 0, 0, 0.04)",
                drawBorder: false,
                lineWidth: 0.5,
                drawOnChartArea: true,
              },
              ticks: {
                font: {
                  size: 11,
                  family: "'Inter', 'Segoe UI', sans-serif",
                  weight: "400",
                },
                color: "#6b7280",
                maxRotation: 45,
                minRotation: 0,
                padding: 8,
                maxTicksLimit: 10,
              },
            },
            y: {
              beginAtZero: false,
              grid: {
                display: true,
                color: "rgba(0, 0, 0, 0.04)",
                drawBorder: false,
                lineWidth: 0.5,
                drawOnChartArea: true,
              },
              ticks: {
                font: {
                  size: 11,
                  family: "'Inter', 'Segoe UI', sans-serif",
                  weight: "400",
                },
                color: "#6b7280",
                callback: function (value) {
                  // Format professionnel comme dans l'image : "102 000,00 €", "98 000,00 €"
                  return new Intl.NumberFormat("fr-FR", {
                    style: "currency",
                    currency: "EUR",
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                  }).format(value);
                },
                padding: 10,
                maxTicksLimit: 8,
              },
            },
          },
        },
      });
    };

    const formatDate = (dateString) => {
      const date = new Date(dateString);
      return date.toLocaleDateString("fr-FR", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
      });
    };

    const formatPrice = (price) => {
      if (!price) return "-";
      return parseFloat(price).toFixed(8);
    };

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

    const formatNumber = (num) => {
      if (!num) return "0";
      return new Intl.NumberFormat("fr-FR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }).format(num);
    };

    const getDefaultLogo = (symbol) => {
      if (!symbol) return "";
      return normalizeImageUrl("", null, symbol);
    };

    const handleImageError = (event) => {
      // Si l'image ne charge pas, essayer de re-normaliser avec le symbole
      if (crypto.value && crypto.value.symbol) {
        const newLogo = normalizeImageUrl(
          "",
          crypto.value.name,
          crypto.value.symbol
        );
        if (newLogo) {
          event.target.src = newLogo;
        }
      }
    };

    watch(activeTab, async (newTab) => {
      if (newTab === "chart") {
        await nextTick();
        updateChart();
      }
    });

    onMounted(async () => {
      await loadCrypto();
      await loadData();
    });

    return {
      crypto,
      history,
      stats,
      loading,
      activeTab,
      selectedPeriod,
      tabs,
      periods,
      chartCanvas,
      loadData,
      formatDate,
      formatPrice,
      formatCurrency,
      formatMarketCap,
      formatNumber,
      getDefaultLogo,
      handleImageError,
    };
  },
};
</script>

<style scoped>
.crypto-detail-container {
  padding: 2rem;
  max-width: 1400px;
  margin: 0 auto;
}

.detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 2rem;
}

.btn-back {
  padding: 0.5rem 1rem;
  background: #38618c;
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.9rem;
}

.btn-back:hover {
  background: #2d4d6f;
}

.btn-refresh {
  padding: 0.5rem 1rem;
  background: #01ff19;
  color: #000;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.9rem;
  font-weight: 600;
}

.btn-refresh:hover {
  background: #00cc14;
}

.btn-refresh:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.crypto-header-info {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex: 1;
}

.crypto-logo-large {
  width: 60px;
  height: 60px;
  border-radius: 50%;
}

.crypto-header-info h1 {
  margin: 0;
  font-size: 1.8rem;
}

.crypto-symbol {
  margin: 0;
  color: #666;
  font-size: 1rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.stat-label {
  font-size: 0.85rem;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  font-size: 1.5rem;
  font-weight: bold;
  color: #38618c;
}

.stat-value.positive {
  color: #01ff19;
}

.stat-value.negative {
  color: #ff5964;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  margin-bottom: 2rem;
}

.kpi-card {
  background: white;
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.kpi-label {
  font-size: 0.85rem;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.kpi-value {
  font-size: 1.5rem;
  font-weight: bold;
  color: #38618c;
}

.kpi-value.positive {
  color: #01ff19;
}

.kpi-value.negative {
  color: #ff5964;
}

.tabs-container {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 2rem;
  border-bottom: 2px solid #e5e7eb;
}

.tab-button {
  padding: 0.75rem 1.5rem;
  background: transparent;
  border: none;
  border-bottom: 3px solid transparent;
  cursor: pointer;
  font-size: 1rem;
  color: #666;
  transition: all 0.3s;
}

.tab-button:hover {
  color: #38618c;
}

.tab-button.active {
  color: #38618c;
  border-bottom-color: #38618c;
  font-weight: bold;
}

.tab-content {
  background: linear-gradient(135deg, #ffffff 0%, #fafbfc 100%);
  border-radius: 16px;
  padding: 2.5rem;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.chart-section {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.chart-header h3 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  color: #1f2937;
  letter-spacing: -0.02em;
}

.chart-controls {
  display: flex;
  gap: 0.5rem;
}

.period-btn {
  padding: 0.5rem 1rem;
  background: #f3f4f6;
  border: none;
  border-radius: 20px;
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  transition: all 0.2s ease;
}

.period-btn:hover {
  background: #e5e7eb;
  color: #374151;
}

.period-btn.active {
  background: #3b82f6;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3);
}

.chart-container {
  height: 500px;
  position: relative;
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  border-radius: 16px;
  padding: 2rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.table-section {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.table-header h3 {
  margin: 0;
  font-size: 1.5rem;
}

.period-select {
  padding: 0.5rem 1rem;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  font-size: 0.9rem;
}

.table-wrapper {
  overflow-x: auto;
}

.history-table {
  width: 100%;
  border-collapse: collapse;
}

.history-table thead {
  background: #f3f4f6;
}

.history-table th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: #38618c;
  border-bottom: 2px solid #e5e7eb;
}

.history-table td {
  padding: 1rem;
  border-bottom: 1px solid #e5e7eb;
}

.history-table tbody tr:hover {
  background: #f9fafb;
}

.close-price {
  font-weight: bold;
  color: #38618c;
}

.high-price {
  color: #01ff19;
}

.low-price {
  color: #ff5964;
}

.loading-cell,
.empty-cell {
  text-align: center;
  padding: 3rem;
  color: #666;
}

.info-section {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.info-section h3 {
  margin: 0;
  font-size: 1.5rem;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.info-label {
  font-size: 0.85rem;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  font-size: 1.1rem;
  font-weight: 600;
  color: #1a1a2e;
}

.info-value.positive {
  color: #01ff19;
}

.info-value.negative {
  color: #ff5964;
}

.badge {
  display: inline-block;
  padding: 0.25rem 0.75rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
}

.badge-success {
  background: rgba(1, 255, 25, 0.1);
  color: #01ff19;
}

.badge-error {
  background: rgba(255, 89, 100, 0.1);
  color: #ff5964;
}

@media (max-width: 768px) {
  .crypto-detail-container {
    padding: 1rem;
  }

  .detail-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid,
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .chart-container {
    height: 300px;
  }

  .table-wrapper {
    overflow-x: scroll;
  }
}
</style>
