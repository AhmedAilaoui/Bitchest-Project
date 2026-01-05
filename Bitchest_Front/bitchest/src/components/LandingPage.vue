<template>
  <div class="landing-page">
    <!-- HEADER -->
    <header class="landing-header">
      <div class="landing-logo" @click="scrollToTop">
        <img
          src="@/assets/img/bitchest_logo.png"
          alt="BitChest Logo"
          class="logo-img"
        />
      </div>
      <nav class="landing-nav">
        <a href="#home" @click.prevent="scrollTo('hero')">Home</a>
        <a href="#about" @click.prevent="scrollTo('about')">About Us</a>
        <button class="btn-primary" @click="openLoginModal">Login</button>
      </nav>
    </header>

    <!-- HERO SECTION -->
    <section id="hero" class="landing-hero">
      <div class="landing-hero-left">
        <h1>The largest<span class="highlight">Crypto Marketplace</span></h1>
        <p>
          Buy, sell, and store hundreds of cryptocurrencies and protect your
          wallet in an easy way. Join thousands of traders and investors
          worldwide.
        </p>

        <div class="landing-signup">
          <input
            v-model="email"
            type="email"
            class="landing-input-email"
            placeholder="Entrez votre email"
            @keyup.enter="handleRegistration"
          />

          <button class="btn-primary" @click="handleRegistration">
            Demander une inscription
          </button>
        </div>
      </div>

      <div class="landing-hero-right">
        <div class="coins-showcase">
          <img :src="coinsImg" alt="Cryptocurrencies" class="coins-image" />
        </div>
      </div>
    </section>

    <!-- ABOUT SECTION -->
    <section id="about" class="landing-section">
      <div class="landing-about">
        <div class="landing-about-img">
          <img :src="aboutImg" alt="About Bitchest" />
        </div>
        <div class="landing-about-text">
          <h3>What Is Bitchest?</h3>
          <p>
            Created by Jérôme, a passionate crypto trader, Bitchest
            CryptoCurrencies allows you to buy and sell your crypto coins in a
            secure way.
          </p>
          <p>
            Our platform provides cutting-edge technology to ensure your
            investments are safe and your trading experience is seamless.
          </p>
          <button class="btn-secondary" @click="openAboutDetails">
            Learn More
          </button>
        </div>
      </div>
    </section>

    <!-- FOOTER -->
    <footer class="landing-footer">
      <div class="landing-footer-content">
        <div class="landing-footer-section">
          <h3>Bitchest</h3>
          <p>
            Trade and grow your cryptocurrency portfolio securely with Bitchest.
          </p>
        </div>
        <div class="landing-footer-section">
          <h3>Quick Links</h3>
          <div class="landing-footer-links">
            <a href="#" @click.prevent="scrollTo('home')">Home</a>
            <a href="#" @click.prevent="scrollTo('about')">About</a>
            <a href="#" @click.prevent="scrollTo('trade')">Trade</a>
            <a href="#" @click.prevent="scrollTo('services')">Services</a>
          </div>
        </div>
        <div class="landing-footer-section">
          <h3>Support</h3>
          <div class="landing-footer-links">
            <a href="#">Contact Us</a>
            <a href="#">FAQ</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
          </div>
        </div>
      </div>
      <div class="landing-footer-bottom">
        © 2025 Bitchest. All rights reserved.
      </div>
    </footer>

    <!-- MODALS -->
    <!-- Login Modal -->
    <div v-if="showLoginModal" class="modal-overlay" @click="closeLoginModal">
      <div class="modal-content" @click.stop>
        <button class="modal-close" @click="closeLoginModal">&times;</button>
        <h2>Connexion à Bitchest</h2>
        <form @submit.prevent="handleLogin">
          <div class="form-group">
            <label>Email <span class="required">*</span></label>
            <input
              v-model="loginForm.email"
              type="email"
              required
              :disabled="isLoggingIn"
              placeholder="votre.email@example.com"
            />
            <span v-if="loginErrors.email" class="error-message">{{
              loginErrors.email
            }}</span>
          </div>
          <div class="form-group">
            <label>Mot de passe <span class="required">*</span></label>
            <input
              v-model="loginForm.password"
              type="password"
              required
              :disabled="isLoggingIn"
              placeholder="Votre mot de passe"
            />
            <span v-if="loginErrors.password" class="error-message">{{
              loginErrors.password
            }}</span>
          </div>
          <button
            type="submit"
            class="btn-primary"
            :disabled="isLoggingIn"
            style="width: 100%; margin-top: 20px"
          >
            <span v-if="isLoggingIn" class="loading-spinner"></span>
            {{ isLoggingIn ? "Connexion..." : "Se connecter" }}
          </button>
          <p class="form-footer">
            Pas encore de compte ?
            <a
              href="#"
              @click.prevent="
                closeLoginModal();
                scrollTo('hero');
              "
              >Faire une demande d'inscription</a
            >
          </p>
        </form>
      </div>
    </div>

    <!-- Success Notification -->
    <div
      v-if="showNotification"
      class="notification"
      :class="notificationClass"
    >
      {{ notificationMessage }}
    </div>
  </div>
</template>

<script>
import coinsImg from "../assets/img/4a2077efaea7d9aaf4a80e49ac73dbc5.jpg";
import aboutImg from "../assets/img/about-hero.jpg";
import authService from "@/services/authService";
import clientRequestService from "@/services/clientRequestService";

export default {
  name: "LandingPage",
  data() {
    return {
      email: "",
      coinsImg: coinsImg,
      // if you want to use a custom about image, place it at src/assets/img/about-hero.jpg
      // and this will use the imported file
      aboutImg: aboutImg,
      showLoginModal: false,
      showNotification: false,
      notificationMessage: "",
      notificationClass: "",
      isLoggingIn: false,
      loginForm: {
        email: "",
        password: "",
      },
      loginErrors: {},
    };
  },
  methods: {
    scrollTo(section) {
      const element = document.getElementById(section);
      if (element) {
        element.scrollIntoView({ behavior: "smooth" });
      }
    },
    scrollToTop() {
      window.scrollTo({ top: 0, behavior: "smooth" });
    },
    async handleRegistration() {
      if (!this.email) {
        this.showNotif("Please enter a valid email", "error");
        return;
      }

      try {
        // Submit client request
        await clientRequestService.submitRequest(this.email);
        this.showNotif(
          "✅ Demande d'inscription envoyée! L'administrateur examinera votre demande.",
          "success"
        );
        this.email = "";

        // Clear after 5 seconds
        setTimeout(() => {
          this.showNotification = false;
        }, 5000);
      } catch (error) {
        // Gérer les erreurs du backend
        const errorMessage =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors de l'envoi de la demande. Veuillez réessayer.";
        this.showNotif(errorMessage, "error");
        console.error("Registration request error:", error);
      }
    },
    openLoginModal() {
      this.showLoginModal = true;
    },
    closeLoginModal() {
      this.showLoginModal = false;
      this.loginForm = { email: "", password: "" };
      this.loginErrors = {};
    },
    async handleLogin() {
      this.loginErrors = {};
      this.isLoggingIn = true;

      try {
        // Validation côté client
        if (!this.loginForm.email || !this.loginForm.email.includes("@")) {
          this.loginErrors.email = "Veuillez entrer un email valide";
          this.isLoggingIn = false;
          return;
        }
        if (!this.loginForm.password) {
          this.loginErrors.password = "Veuillez entrer votre mot de passe";
          this.isLoggingIn = false;
          return;
        }

        const result = await authService.login(
          this.loginForm.email,
          this.loginForm.password
        );

        if (result.success) {
          const userName =
            result.user?.first_name || result.user?.firstName || "Utilisateur";
          this.showNotif(`Bienvenue, ${userName}!`, "success");
          this.closeLoginModal();
          // Redirect based on user role
          setTimeout(() => {
            const userRole = result.user?.role;
            if (userRole === "admin") {
              this.$router.push("/admin");
            } else {
              this.$router.push("/user");
            }
          }, 1000);
        } else {
          this.showNotif(result.error || "Erreur de connexion", "error");
        }
      } catch (error) {
        // Gérer les erreurs de validation du backend
        if (error.response?.data?.errors) {
          this.loginErrors = error.response.data.errors;
          const firstError = Object.values(error.response.data.errors)[0];
          const errorMessage = Array.isArray(firstError)
            ? firstError[0]
            : firstError;
          this.showNotif(errorMessage, "error");
        } else {
          const errorMessage =
            error.message ||
            error?.response?.data?.message ||
            "Erreur lors de la connexion";
          this.showNotif(errorMessage, "error");
        }
        console.error("Login error:", error);
      } finally {
        this.isLoggingIn = false;
      }
    },
    openAboutDetails() {
      this.showNotif("Loading more information about Bitchest...", "info");
    },
    showNotif(message, type = "info") {
      this.notificationMessage = message;
      this.notificationClass = `notification-${type}`;
      this.showNotification = true;
      console.log(this.notificationMessage);
      console.log(this.notificationClass);
      console.log(this.showNotification);
      setTimeout(() => {
        this.showNotification = false;
      }, 4000);
    },
  },
};
</script>

<style scoped>
@import "../assets/style/landing.css";

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

.modal-content {
  background: #fff;
  border-radius: 20px;
  padding: 40px;
  max-width: 500px;
  width: 90%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  position: relative;
  animation: slideUp 0.3s ease;
}

@keyframes slideUp {
  from {
    transform: translateY(50px);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

.modal-close {
  position: absolute;
  top: 20px;
  right: 20px;
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #999;
  transition: color 0.3s ease;
}

.modal-close:hover {
  color: var(--accent-red);
}

.modal-content h2 {
  margin: 0 0 25px 0;
  color: var(--text-dark);
  font-size: 28px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: var(--text-dark);
  font-size: 14px;
}

.form-group input {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  font-family: "Poppins", sans-serif;
  font-size: 14px;
  transition: border-color 0.3s ease;
}

.form-group input:focus {
  outline: none;
  border-color: var(--accent-green);
}

.form-group input:disabled {
  background-color: #f5f5f5;
  cursor: not-allowed;
  opacity: 0.7;
}

.form-group input.error {
  border-color: var(--accent-red);
}

.required {
  color: var(--accent-red);
  font-weight: bold;
}

.error-message {
  display: block;
  color: var(--accent-red);
  font-size: 12px;
  margin-top: 5px;
  font-weight: 500;
}

.form-hint {
  display: block;
  color: #666;
  font-size: 12px;
  margin-top: 5px;
}

.form-footer {
  text-align: center;
  margin-top: 20px;
  color: #666;
  font-size: 14px;
}

.form-footer a {
  color: var(--accent-green);
  text-decoration: none;
  font-weight: 600;
  margin-left: 5px;
}

.form-footer a:hover {
  text-decoration: underline;
}

.loading-spinner {
  display: inline-block;
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 0.8s linear infinite;
  margin-right: 8px;
  vertical-align: middle;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  pointer-events: none;
}

.crypto-item {
  padding: 12px;
  margin: 8px 0;
  background: rgba(1, 255, 25, 0.1);
  border-left: 4px solid var(--accent-green);
  border-radius: 5px;
  font-weight: 500;
}

/* Notification Styles */
.notification {
  position: fixed;
  top: 30px;
  right: 30px;
  padding: 16px 24px;
  border-radius: 10px;
  font-weight: 600;
  z-index: 2000;
  animation: slideIn 0.3s ease;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
}

@keyframes slideIn {
  from {
    transform: translateX(400px);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.notification-success {
  background: linear-gradient(135deg, var(--accent-green) 0%, #00ff00 100%);
  color: #000;
}

.notification-error {
  background: linear-gradient(135deg, var(--accent-red) 0%, #ff7f82 100%);
  color: #fff;
}

.notification-info {
  background: linear-gradient(135deg, var(--accent-blue) 0%, #5ec4ff 100%);
  color: #fff;
}

@media (max-width: 768px) {
  .modal-content {
    padding: 30px 20px;
  }

  .notification {
    top: 20px;
    right: 20px;
    left: 20px;
  }
}
</style>
